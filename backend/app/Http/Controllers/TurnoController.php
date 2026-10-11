<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Enums\Rol;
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
     * Reserva un turno pendiente para la clienta autenticada (RF-10).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'servicio_id' => ['required', Rule::exists('servicios', 'id')->where('activo', true)],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ]);

        $servicio = Servicio::findOrFail($validated['servicio_id']);
        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        DB::transaction(function () use ($request, $servicio, $fecha, $validated) {
            // Bloqueo de la agenda de la administradora: serializa las reservas
            // concurrentes, de modo que la verificación y el alta se hagan de a una.
            Usuario::where('rol', Rol::Administradora->value)->lockForUpdate()->get('id');

            if (! in_array($validated['hora_inicio'], Turno::horariosLibres($servicio, $fecha), true)) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $inicio = $fecha->copy()->setTimeFromTimeString($validated['hora_inicio']);

            Turno::create([
                'clienta_id' => $request->user()->id,
                'servicio_id' => $servicio->id,
                'fecha' => $fecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($servicio->duracion_minutos)->format('H:i'),
                'precio_servicio' => $servicio->precio,
                'estado' => EstadoTurno::Pendiente,
            ]);
        });

        return redirect()
            ->route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => $fecha->toDateString()])
            ->with('exito', "Turno reservado a las {$validated['hora_inicio']} hs. Queda pendiente de confirmación.");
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
        $fecha = isset($validated['fecha'])
            ? Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay()
            : $turno->fecha->copy();

        return Inertia::render('Turnos/Reprogramar', [
            'turno' => [
                'id' => $turno->id,
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
            ],
            'servicio' => $servicio->only(['id', 'nombre', 'duracion_minutos']),
            'fecha' => $fecha->toDateString(),
            'horarios' => Turno::horariosLibres($servicio, $fecha, $turno),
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

        $servicio = $turno->servicio;
        $nuevaFecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        DB::transaction(function () use ($turno, $servicio, $nuevaFecha, $validated) {
            Usuario::where('rol', Rol::Administradora->value)->lockForUpdate()->get('id');

            $turno->refresh();
            $this->verificarModificable($turno, 'reprogramar');

            if (! in_array($validated['hora_inicio'], Turno::horariosLibres($servicio, $nuevaFecha, $turno), true)) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $inicio = $nuevaFecha->copy()->setTimeFromTimeString($validated['hora_inicio']);

            $turno->update([
                'fecha' => $nuevaFecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($servicio->duracion_minutos)->format('H:i'),
            ]);
        });

        return redirect()
            ->route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => $nuevaFecha->toDateString()])
            ->with('exito', "Turno reprogramado a las {$validated['hora_inicio']} hs.");
    }

    /**
     * Cancela un turno propio pendiente o confirmado; el horario vuelve a quedar libre (RF-12).
     */
    public function cancelar(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->clienta_id === $request->user()->id, 403);

        DB::transaction(function () use ($turno) {
            Usuario::where('rol', Rol::Administradora->value)->lockForUpdate()->get('id');

            $turno->refresh();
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
        if (! in_array($turno->estado, [EstadoTurno::Pendiente, EstadoTurno::Confirmado], true)) {
            throw ValidationException::withMessages([
                'hora_inicio' => "Solo se pueden {$accion} turnos pendientes o confirmados.",
            ]);
        }

        $inicioOriginal = $turno->fecha->copy()->setTimeFromTimeString($turno->hora_inicio);

        if ($inicioOriginal->lt(now()->addHours(2))) {
            throw ValidationException::withMessages([
                'hora_inicio' => "Solo se puede {$accion} con al menos 2 horas de anticipación.",
            ]);
        }
    }
}
