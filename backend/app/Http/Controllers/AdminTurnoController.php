<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminTurnoController extends Controller
{
    /**
     * Confirma un turno pendiente (RF-13).
     */
    public function confirmar(Turno $turno): RedirectResponse
    {
        DB::transaction(function () use ($turno) {
            $turno->bloquearFila();

            if ($turno->estado !== EstadoTurno::Pendiente) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se puede confirmar un turno pendiente.',
                ]);
            }

            $turno->update(['estado' => EstadoTurno::Confirmado]);
        });

        return back()->with('exito', 'Turno confirmado.');
    }

    /**
     * Marca como atendido un turno confirmado (RF-13).
     */
    public function atender(Turno $turno): RedirectResponse
    {
        DB::transaction(function () use ($turno) {
            $turno->bloquearFila();

            if ($turno->estado !== EstadoTurno::Confirmado) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se puede marcar como atendido un turno confirmado.',
                ]);
            }

            $turno->update(['estado' => EstadoTurno::Atendido]);
        });

        return back()->with('exito', 'Turno marcado como atendido.');
    }

    /**
     * Cancela cualquier turno activo, con motivo opcional (RF-13). A diferencia
     * de la cancelación de la propia clienta (RF-12), no exige anticipación
     * mínima.
     */
    public function cancelar(Request $request, Turno $turno): RedirectResponse
    {
        $validated = $request->validate([
            'motivo_cancelacion' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($turno, $validated) {
            $turno->bloquearFila();

            if (! $turno->estaActivo()) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se pueden cancelar turnos pendientes o confirmados.',
                ]);
            }

            $turno->update([
                'estado' => EstadoTurno::Cancelado,
                'motivo_cancelacion' => $validated['motivo_cancelacion'] ?? null,
            ]);
        });

        return back()->with('exito', 'Turno cancelado.');
    }

    /**
     * Formulario para elegir el nuevo horario al reprogramar cualquier turno (RF-13).
     */
    public function formularioReprogramar(Request $request, Turno $turno): Response
    {
        $validated = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $servicio = $turno->servicio;
        $fecha = Turno::fechaFormularioReprogramar($turno, $validated['fecha'] ?? null);

        return Inertia::render('Admin/Turnos/Reprogramar', [
            'turno' => [
                'id' => $turno->id,
                'clienta' => $turno->clienta->only(['nombre', 'apellido']),
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
            ],
            // 'duracion_minutos' expone duracion_max, ver nota en TurnoController.
            'servicio' => ['id' => $servicio->id, 'nombre' => $servicio->nombre, 'duracion_minutos' => $servicio->duracion_max],
            'fecha' => $fecha->toDateString(),
            'horarios' => Turno::horariosLibres($servicio, $fecha, $turno, $turno->profesional, $turno->duracion_total),
        ]);
    }

    /**
     * Reprograma cualquier turno activo a un nuevo horario libre (RF-13). A
     * diferencia de la reprogramación de la propia clienta (RF-11), no exige
     * anticipación mínima respecto del horario original.
     */
    public function reprogramar(Request $request, Turno $turno): RedirectResponse
    {
        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ]);

        $nuevaFecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        $turno->reprogramarA($nuevaFecha, $validated['hora_inicio']);

        return back()->with('exito', "Turno reprogramado a las {$validated['hora_inicio']} hs.");
    }
}
