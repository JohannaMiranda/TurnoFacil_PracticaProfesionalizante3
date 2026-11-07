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
            ->with('servicio:id,nombre')
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get()
            ->map(fn (Turno $turno) => [
                'id' => $turno->id,
                'servicio' => $turno->servicio->nombre,
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
                'hora_fin' => substr($turno->hora_fin, 0, 5),
                'precio_servicio' => $turno->precio_servicio,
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
            'recargo_servicio_ajeno' => ['nullable', 'numeric', 'min:0'],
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

            $precioTotal = $servicio->precio + $adicionales->sum('precio') + ($validated['recargo_servicio_ajeno'] ?? 0);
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
                'servicio_ajeno' => $validated['servicio_ajeno'] ?? false,
                'recargo_servicio_ajeno' => $validated['recargo_servicio_ajeno'] ?? null,
                'precio_total' => $precioTotal,
                'duracion_total' => $duracionTotal,
                'estado' => EstadoTurno::Pendiente,
            ]);

            foreach ($adicionales as $adicional) {
                $turno->adicionales()->create([
                    'servicio_id' => $adicional->id,
                    'precio' => $adicional->precio,
                ]);
            }
        });

        return $servicio;
    }

    /**
     * Reserva un combo (RF-C04): duración fija del combo (sin adicionales,
     * sin a domicilio/servicio ajeno — no previstos para combos), con la
     * profesional elegida o "cualquiera disponible" entre las que ofrecen
     * **todos** los servicios del combo. `turnos.servicio_id` guarda el
     * primer servicio del combo como referencia histórica — el precio y la
     * duración reales están en `precio_total`/`duracion_total` y el combo
     * en sí en `combo_id` (ver docs/decisiones.md).
     *
     * @param  array<string, mixed>  $validated
     */
    private function reservarCombo(Request $request, array $validated, Carbon $fecha): void
    {
        $combo = Combo::with('servicios')->findOrFail($validated['combo_id']);
        $servicioReferencia = $combo->servicios->first();
        $idsServicios = $combo->servicios->pluck('id');

        $candidatas = Usuario::profesionales()
            ->where('activo', true)
            ->get()
            ->filter(fn (Usuario $profesional) => $idsServicios->diff($profesional->serviciosOfrecidos->pluck('id'))->isEmpty())
            ->values();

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
            // 'duracion_minutos' expone duracion_max: por ahora el contrato con el
            // frontend sigue siendo un único número (igual que antes de la
            // ampliación multi-profesional); exponer el rango real queda para
            // cuando el ABM de servicios lo necesite.
            'servicio' => ['id' => $servicio->id, 'nombre' => $servicio->nombre, 'duracion_minutos' => $servicio->duracion_max],
            'fecha' => $fecha->toDateString(),
            'horarios' => Turno::horariosLibres($servicio, $fecha, $turno, $turno->profesional, $turno->duracion_total),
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

        return redirect()
            ->route('reserva.horarios', ['servicio' => $turno->servicio_id, 'fecha' => $nuevaFecha->toDateString()])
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
