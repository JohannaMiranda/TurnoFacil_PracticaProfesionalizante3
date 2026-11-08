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

class ProfesionalTurnoController extends Controller
{
    /**
     * Confirma un turno propio pendiente (RF-P02). Mismo criterio que
     * AdminTurnoController@confirmar, pero solo sobre turnos propios.
     */
    public function confirmar(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->perteneceA($request->user()), 403);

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
     * Marca como atendido un turno propio confirmado (RF-P02).
     */
    public function atender(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->perteneceA($request->user()), 403);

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
     * Cancela un turno propio activo, con motivo opcional (RF-P02). Igual
     * que la administradora (RF-13), no exige anticipación mínima.
     */
    public function cancelar(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->perteneceA($request->user()), 403);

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
     * Formulario para elegir el nuevo horario al reprogramar un turno propio (RF-P02).
     */
    public function formularioReprogramar(Request $request, Turno $turno): Response
    {
        abort_unless($turno->perteneceA($request->user()), 403);

        $validated = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $servicio = $turno->servicio;
        $fecha = Turno::fechaFormularioReprogramar($turno, $validated['fecha'] ?? null);

        return Inertia::render('Profesional/Turnos/Reprogramar', [
            'turno' => [
                'id' => $turno->id,
                'clienta' => $turno->clienta->only(['nombre', 'apellido']),
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
            ],
            // Nombre y duración del turno: los del combo si es una reserva de combo.
            'servicio' => ['id' => $servicio->id, 'nombre' => $turno->nombreParaMostrar(), 'duracion_minutos' => $turno->duracionParaMostrar()],
            'fecha' => $fecha->toDateString(),
            'horarios' => $turno->horariosLibresParaReprogramar($fecha),
        ]);
    }

    /**
     * Reprograma un turno propio activo a un nuevo horario libre (RF-P02).
     */
    public function reprogramar(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($turno->perteneceA($request->user()), 403);

        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ]);

        $nuevaFecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        $turno->reprogramarA($nuevaFecha, $validated['hora_inicio']);

        return back()->with('exito', "Turno reprogramado a las {$validated['hora_inicio']} hs.");
    }
}
