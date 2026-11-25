<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Http\Requests\CancelarTurnoRequest;
use App\Http\Requests\FechaReprogramacionRequest;
use App\Http\Requests\ReprogramarTurnoPersonalRequest;
use App\Models\Turno;
use App\Repositories\TurnoRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminTurnoController extends Controller
{
    public function __construct(private TurnoRepositoryInterface $turnos) {}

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

            $this->turnos->cambiarEstado($turno, EstadoTurno::Confirmado);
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

            $this->turnos->cambiarEstado($turno, EstadoTurno::Atendido);
        });

        return back()->with('exito', 'Turno marcado como atendido.');
    }

    /**
     * Cancela cualquier turno activo, con motivo opcional (RF-13). A diferencia
     * de la cancelación de la propia clienta (RF-12), no exige anticipación
     * mínima.
     */
    public function cancelar(CancelarTurnoRequest $request, Turno $turno): RedirectResponse
    {
        $validated = $request->validated();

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
    public function formularioReprogramar(FechaReprogramacionRequest $request, Turno $turno): Response
    {
        $validated = $request->validated();

        $servicio = $turno->servicio;
        $fecha = Turno::fechaFormularioReprogramar($turno, $validated['fecha'] ?? null);

        return Inertia::render('Admin/Turnos/Reprogramar', [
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
     * Reprograma cualquier turno activo a un nuevo horario libre (RF-13). A
     * diferencia de la reprogramación de la propia clienta (RF-11), no exige
     * anticipación mínima respecto del horario original.
     */
    public function reprogramar(ReprogramarTurnoPersonalRequest $request, Turno $turno): RedirectResponse
    {
        $validated = $request->validated();

        $nuevaFecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        $turno->reprogramarA($nuevaFecha, $validated['hora_inicio']);

        return back()->with('exito', "Turno reprogramado a las {$validated['hora_inicio']} hs.");
    }
}
