<?php

namespace App\Services;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use App\Repositories\TurnoRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Caso de uso "reservar un turno" (RF-10): servicio suelto con adicionales,
 * combo de una categoría o combo mixto. Concentra la asignación de profesional
 * y el bloqueo de agenda que evita el doble-booking.
 */
class ReservaTurnoService
{
    public function __construct(private TurnoRepositoryInterface $turnos) {}

    /**
     * Reserva un turno pendiente para la clienta con los datos ya validados
     * por ReservarTurnoRequest.
     *
     * @param  array<string, mixed>  $validated
     */
    public function reservar(Usuario $clienta, array $validated): void
    {
        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        if (! empty($validated['combo_id'])) {
            $this->reservarCombo($clienta, $validated, $fecha);

            return;
        }

        $this->reservarServicio($clienta, $validated, $fecha);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function reservarServicio(Usuario $clienta, array $validated, Carbon $fecha): void
    {
        $servicio = Servicio::findOrFail($validated['servicio_id']);
        $adicionales = Servicio::whereIn('id', $validated['adicionales'] ?? [])->get();
        $duracionTotal = $servicio->duracion_max + $adicionales->sum('duracion_max');

        // Profesionales candidatas: la elegida, o todas las que ofrecen el
        // servicio si la clienta pidió "cualquiera disponible" (RF-R02).
        $candidatas = $servicio->profesionales()->where('activo', true)->orderBy('id')->get();

        if (! empty($validated['profesional_id'])) {
            $candidatas = $candidatas->where('id', $validated['profesional_id'])->values();
        }

        if ($candidatas->isEmpty()) {
            throw ValidationException::withMessages([
                'profesional_id' => 'La profesional elegida no ofrece este servicio.',
            ]);
        }

        DB::transaction(function () use ($clienta, $servicio, $fecha, $validated, $adicionales, $duracionTotal, $candidatas) {
            // Bloqueo de la agenda de esa fecha, para cada profesional candidata:
            // serializa las reservas concurrentes de ese día, de modo que la
            // verificación y el alta se hagan de a una.
            $candidatas->each(fn ($candidata) => $this->turnos->bloquearAgenda($fecha, $candidata));

            $profesionalAsignada = $candidatas->first(
                fn ($candidata) => in_array(
                    $validated['hora_inicio'],
                    Turno::horariosLibres($servicio, $fecha, profesional: $candidata, duracionMinutos: $duracionTotal),
                    true,
                )
            );

            if (! $profesionalAsignada) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            // RF-R05: el recargo es fijo y lo define el negocio; la clienta
            // solo indica si el turno es sobre un trabajo hecho en otro salón.
            $servicioAjeno = $validated['servicio_ajeno'] ?? false;
            $recargo = $servicioAjeno ? config('turnofacil.recargo_servicio_ajeno') : null;
            $precioTotal = $servicio->precio + $adicionales->sum('precio') + ($recargo ?? 0);
            $inicio = $fecha->copy()->setTimeFromTimeString($validated['hora_inicio']);

            // Última verificación, con la agenda ya bloqueada: ningún turno vigente puede pisar el bloque.
            $fin = $inicio->copy()->addMinutes($duracionTotal);

            if ($this->turnos->haySuperposicion($profesionalAsignada, $fecha, $inicio->format('H:i'), $fin->format('H:i'))) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $turno = $this->turnos->crear([
                'clienta_id' => $clienta->id,
                'profesional_id' => $profesionalAsignada->id,
                'servicio_id' => $servicio->id,
                'fecha' => $fecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($duracionTotal)->format('H:i'),
                'precio_servicio' => $servicio->precio,
                'a_domicilio' => $validated['a_domicilio'] ?? false,
                'direccion' => $validated['direccion'] ?? null,
                'servicio_ajeno' => $servicioAjeno,
                'recargo_servicio_ajeno' => $recargo,
                'precio_total' => $precioTotal,
                'duracion_total' => $duracionTotal,
                'estado' => EstadoTurno::Pendiente,
            ]);

            foreach ($adicionales as $adicional) {
                $turno->adicionales()->create([
                    'servicio_id' => $adicional->id,
                    'profesional_id' => $turno->profesional_id,
                    'precio' => $adicional->precio,
                ]);
            }
        });
    }

    /**
     * Reserva un combo (RF-C04): duración fija del combo (sin adicionales,
     * sin a domicilio/servicio ajeno — no previstos para combos). Si mezcla
     * categorías (uñas + pestañas y cejas), lo atienden dos profesionales a
     * la vez (RF-C06) y la clienta no elige profesional, el sistema asigna
     * la pareja; si es de una sola categoría, con la profesional elegida o
     * "cualquiera disponible" entre las que ofrecen **todos** sus servicios.
     *
     * @param  array<string, mixed>  $validated
     */
    private function reservarCombo(Usuario $clienta, array $validated, Carbon $fecha): void
    {
        $combo = Combo::with('servicios')->findOrFail($validated['combo_id']);

        if ($combo->esMixto()) {
            $this->reservarComboMixto($clienta, $combo, $fecha, $validated);

            return;
        }

        $servicioReferencia = $combo->servicios->first();
        $candidatas = $combo->candidatasPorCategoria()->sole();

        if (! empty($validated['profesional_id'])) {
            $candidatas = $candidatas->where('id', $validated['profesional_id'])->values();
        }

        if ($candidatas->isEmpty()) {
            throw ValidationException::withMessages([
                'profesional_id' => 'La profesional elegida no ofrece todos los servicios de este combo.',
            ]);
        }

        DB::transaction(function () use ($clienta, $combo, $servicioReferencia, $fecha, $validated, $candidatas) {
            $candidatas->each(fn ($candidata) => $this->turnos->bloquearAgenda($fecha, $candidata));

            $profesionalAsignada = $candidatas->first(
                fn ($candidata) => in_array(
                    $validated['hora_inicio'],
                    Turno::horariosLibresParaCombo($combo, $fecha, $candidata),
                    true,
                )
            );

            if (! $profesionalAsignada) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $inicio = $fecha->copy()->setTimeFromTimeString($validated['hora_inicio']);

            $this->turnos->crear([
                'clienta_id' => $clienta->id,
                'profesional_id' => $profesionalAsignada->id,
                'servicio_id' => $servicioReferencia->id,
                'combo_id' => $combo->id,
                'fecha' => $fecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($combo->duracion_minutos)->format('H:i'),
                'precio_servicio' => $servicioReferencia->precio,
                'precio_total' => $combo->precio,
                'duracion_total' => $combo->duracion_minutos,
                'estado' => EstadoTurno::Pendiente,
            ]);
        });
    }

    /**
     * Reserva un combo mixto (RF-C06): busca, entre las candidatas de cada
     * categoría, un par que tenga el horario pedido libre en las dos a la
     * vez, bloqueando ambas agendas en el mismo orden (por id) dentro de la
     * transacción para no generar un deadlock cruzado con otra reserva
     * concurrente. No admite elegir profesional — el sistema asigna la
     * pareja. `turnos.profesional_id` guarda la de menor id como referencia;
     * la otra queda registrada en `turno_servicio.profesional_id` de cada
     * servicio que atiende (ver docs/decisiones.md).
     *
     * @param  array<string, mixed>  $validated
     */
    private function reservarComboMixto(Usuario $clienta, Combo $combo, Carbon $fecha, array $validated): void
    {
        $candidatasPorCategoria = $combo->candidatasPorCategoria();
        [$candidatasA, $candidatasB] = $candidatasPorCategoria->values()->all();

        if ($candidatasA->isEmpty() || $candidatasB->isEmpty()) {
            throw ValidationException::withMessages([
                'hora_inicio' => 'No hay profesionales disponibles para este combo mixto.',
            ]);
        }

        DB::transaction(function () use ($clienta, $combo, $candidatasA, $candidatasB, $fecha, $validated) {
            $candidatasA->merge($candidatasB)
                ->unique('id')
                ->sortBy('id')
                ->each(fn ($candidata) => $this->turnos->bloquearAgenda($fecha, $candidata));

            $par = null;

            foreach ($candidatasA as $profesionalA) {
                foreach ($candidatasB as $profesionalB) {
                    if ($profesionalA->id === $profesionalB->id) {
                        continue;
                    }

                    if (in_array($validated['hora_inicio'], Turno::horariosLibresParaComboMixto($combo, $fecha, $profesionalA, $profesionalB), true)) {
                        $par = [$profesionalA, $profesionalB];
                        break 2;
                    }
                }
            }

            if (! $par) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            [$profesionalA, $profesionalB] = $par;
            $profesionalReferencia = $profesionalA->id < $profesionalB->id ? $profesionalA : $profesionalB;
            $servicioReferencia = $combo->servicios->first();
            $inicio = $fecha->copy()->setTimeFromTimeString($validated['hora_inicio']);

            $turno = $this->turnos->crear([
                'clienta_id' => $clienta->id,
                'profesional_id' => $profesionalReferencia->id,
                'servicio_id' => $servicioReferencia->id,
                'combo_id' => $combo->id,
                'fecha' => $fecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($combo->duracion_minutos)->format('H:i'),
                'precio_servicio' => $servicioReferencia->precio,
                'precio_total' => $combo->precio,
                'duracion_total' => $combo->duracion_minutos,
                'estado' => EstadoTurno::Pendiente,
            ]);

            foreach ($combo->servicios as $servicio) {
                $turno->adicionales()->create([
                    'servicio_id' => $servicio->id,
                    'profesional_id' => $this->profesionalQueOfrece($servicio, $profesionalA, $profesionalB)->id,
                    'precio' => $servicio->precio,
                ]);
            }
        });
    }

    /**
     * Cuál de las dos profesionales de un combo mixto atiende un servicio
     * puntual: la que lo tiene en sus servicios ofrecidos (cada una ofrece
     * los de una sola categoría dentro del par, RF-C06).
     */
    private function profesionalQueOfrece(Servicio $servicio, Usuario $profesionalA, Usuario $profesionalB): Usuario
    {
        return $profesionalA->serviciosOfrecidos->contains('id', $servicio->id) ? $profesionalA : $profesionalB;
    }
}
