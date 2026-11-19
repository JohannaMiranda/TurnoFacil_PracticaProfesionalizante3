<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Http\Requests\ReprogramarTurnoRequest;
use App\Http\Requests\ReservarTurnoRequest;
use App\Models\Turno;
use App\Services\MercadoPagoService;
use App\Services\ReservaTurnoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TurnoController extends Controller
{
    public function __construct(private ReservaTurnoService $reservas, private MercadoPagoService $mercadoPago) {}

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
                'pagado' => $turno->pagado_en !== null,
                'puedePagar' => $this->mercadoPago->habilitado() && $turno->puedePagarseOnline(),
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
    public function store(ReservarTurnoRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->reservas->reservar($request->user(), $validated);

        $horaInicio = $validated['hora_inicio'];

        $destino = ! empty($validated['combo_id'])
            ? route('reserva.combo.horarios', ['combo' => $validated['combo_id'], 'fecha' => $validated['fecha']])
            : route('reserva.horarios', ['servicio' => $validated['servicio_id'], 'fecha' => $validated['fecha']]);

        return redirect($destino)
            ->with('exito', "Turno reservado a las {$horaInicio} hs. Queda pendiente de confirmación.");
    }

    /**
     * Formulario para elegir el nuevo horario al reprogramar un turno propio (RF-11).
     */
    public function formularioReprogramar(Request $request, Turno $turno): Response
    {
        Gate::authorize('gestionar', $turno);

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
    public function reprogramar(ReprogramarTurnoRequest $request, Turno $turno): RedirectResponse
    {
        $validated = $request->validated();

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
        Gate::authorize('gestionar', $turno);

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
