<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TurnoController extends Controller
{
    /**
     * Historial propio de turnos de la clienta, del más reciente al más antiguo (RF-16).
     */
    public function misTurnos(Request $request): Response
    {
        $turnos = Turno::where('clienta_id', $request->user()->id)
            ->with(['servicio:id,nombre', 'combo:id,nombre'])
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get()
            ->map(fn (Turno $turno) => [
                'id' => $turno->id,
                'servicio' => $turno->nombreParaMostrar(),
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
                'hora_fin' => substr($turno->hora_fin, 0, 5),
                // Precio total: incluye adicionales y recargo, o el precio del combo.
                'precio_total' => $turno->precio_total,
                'estado' => $turno->estado->value,
                'puedeCancelar' => $turno->esModificable(),
            ]);

        return Inertia::render('Turnos/Historial', [
            'turnos' => $turnos->values(),
        ]);
    }

    /**
     * Reserva un turno pendiente para la clienta autenticada (RF-10), con la
     * profesional elegida (o "cualquiera disponible", RF-R02). Acepta un
     * servicio suelto (con adicionales, a domicilio y servicio ajeno —
     * RF-S03, RF-S06, RF-R04, RF-R05) o, en su lugar, un combo (RF-C04).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // ->where('es_adicional', 0): no se puede pasar `false` acá — Laravel
            // castea el valor a string para el DSL de la regla "exists", y
            // (string) false es "" (no "0"), lo que rompe la comparación.
            'servicio_id' => ['required_without:combo_id', 'nullable', Rule::exists('servicios', 'id')->where('activo', true)->where('es_adicional', 0)],
            'combo_id' => ['required_without:servicio_id', 'nullable', Rule::exists('combos', 'id')->where('activo', true)],
            'profesional_id' => ['nullable', Rule::exists('usuarios', 'id')],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'adicionales' => ['array'],
            'adicionales.*' => [Rule::exists('servicios', 'id')->where('activo', true)->where('es_adicional', true)],
            'a_domicilio' => ['boolean'],
            'direccion' => ['required_if:a_domicilio,true', 'nullable', 'string', 'max:255'],
            'servicio_ajeno' => ['boolean'],
        ]);

        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        if (! empty($validated['combo_id'])) {
            $this->reservarCombo($request, $validated, $fecha);

            return redirect()
                ->route('reserva.combo.horarios', ['combo' => $validated['combo_id'], 'fecha' => $fecha->toDateString()])
                ->with('exito', "Turno reservado a las {$validated['hora_inicio']} hs. Queda pendiente de confirmación.");
        }

        $servicio = $this->reservarServicio($request, $validated, $fecha);

        return redirect()
            ->route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => $fecha->toDateString()])
            ->with('exito', "Turno reservado a las {$validated['hora_inicio']} hs. Queda pendiente de confirmación.");
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function reservarServicio(Request $request, array $validated, Carbon $fecha): Servicio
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

        DB::transaction(function () use ($request, $servicio, $fecha, $validated, $adicionales, $duracionTotal, $candidatas) {
            // Bloqueo de la agenda de esa fecha, para cada profesional candidata:
            // serializa las reservas concurrentes de ese día, de modo que la
            // verificación y el alta se hagan de a una.
            $candidatas->each(fn ($candidata) => Turno::bloquearAgenda($fecha, $candidata));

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

            $turno = Turno::create([
                'clienta_id' => $request->user()->id,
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

        return $servicio;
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
    private function reservarCombo(Request $request, array $validated, Carbon $fecha): void
    {
        $combo = Combo::with('servicios')->findOrFail($validated['combo_id']);

        if ($combo->esMixto()) {
            $this->reservarComboMixto($request, $combo, $fecha, $validated);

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

        DB::transaction(function () use ($request, $combo, $servicioReferencia, $fecha, $validated, $candidatas) {
            $candidatas->each(fn ($candidata) => Turno::bloquearAgenda($fecha, $candidata));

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

            Turno::create([
                'clienta_id' => $request->user()->id,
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
    private function reservarComboMixto(Request $request, Combo $combo, Carbon $fecha, array $validated): void
    {
        $candidatasPorCategoria = $combo->candidatasPorCategoria();
        [$candidatasA, $candidatasB] = $candidatasPorCategoria->values()->all();

        if ($candidatasA->isEmpty() || $candidatasB->isEmpty()) {
            throw ValidationException::withMessages([
                'hora_inicio' => 'No hay profesionales disponibles para este combo mixto.',
            ]);
        }

        DB::transaction(function () use ($request, $combo, $candidatasA, $candidatasB, $fecha, $validated) {
            $candidatasA->merge($candidatasB)
                ->unique('id')
                ->sortBy('id')
                ->each(fn ($candidata) => Turno::bloquearAgenda($fecha, $candidata));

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

            $turno = Turno::create([
                'clienta_id' => $request->user()->id,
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

    /**
     * Formulario para elegir el nuevo horario al reprogramar un turno propio (RF-11).
     */
    public function formularioReprogramar(Request $request, Turno $turno): Response
    {
        abort_unless($turno->clienta_id === $request->user()->id, 403);

        $validated = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $servicio = $turno->servicio;
        $fecha = Turno::fechaFormularioReprogramar($turno, $validated['fecha'] ?? null);

        return Inertia::render('Turnos/Reprogramar', [
            'turno' => [
                'id' => $turno->id,
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
            ],
            // Nombre y duración del turno: los del combo si es una reserva de
            // combo; si no, el servicio con la duración total que bloquea
            // (incluidos sus adicionales).
            'servicio' => ['id' => $servicio->id, 'nombre' => $turno->nombreParaMostrar(), 'duracion_minutos' => $turno->duracionParaMostrar()],
            'fecha' => $fecha->toDateString(),
            'horarios' => $turno->horariosLibresParaReprogramar($fecha),
        ]);
    }

    /**
     * Reprograma un turno propio pendiente o confirmado a un nuevo horario libre (RF-11).
     */
    public function reprogramar(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->clienta_id === $request->user()->id, 403);

        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ]);

        $nuevaFecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        $turno->reprogramarA($nuevaFecha, $validated['hora_inicio'], function (Turno $turno) {
            $this->verificarModificable($turno, 'reprogramar');
        });

        $destino = $turno->combo_id
            ? route('reserva.combo.horarios', ['combo' => $turno->combo_id, 'fecha' => $nuevaFecha->toDateString()])
            : route('reserva.horarios', ['servicio' => $turno->servicio_id, 'fecha' => $nuevaFecha->toDateString()]);

        return redirect($destino)
            ->with('exito', "Turno reprogramado a las {$validated['hora_inicio']} hs.");
    }

    /**
     * Cancela un turno propio pendiente o confirmado; el horario vuelve a quedar libre (RF-12).
     */
    public function cancelar(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->clienta_id === $request->user()->id, 403);

        DB::transaction(function () use ($turno) {
            Turno::bloquearAgenda($turno->fecha);
            $turno->bloquearFila();

            $this->verificarModificable($turno, 'cancelar');

            $turno->update(['estado' => EstadoTurno::Cancelado]);
        });

        return redirect()
            ->route('turnos.historial')
            ->with('exito', 'Turno cancelado. El horario volvió a quedar disponible.');
    }

    /**
     * Un turno solo se modifica si está pendiente o confirmado y faltan al menos 2 horas para su horario original (RF-11, RF-12).
     */
    private function verificarModificable(Turno $turno, string $accion): void
    {
        if (! $turno->esModificable()) {
            throw ValidationException::withMessages([
                'hora_inicio' => "Solo se puede {$accion} un turno pendiente o confirmado con al menos 2 horas de anticipación.",
            ]);
        }
    }
}
