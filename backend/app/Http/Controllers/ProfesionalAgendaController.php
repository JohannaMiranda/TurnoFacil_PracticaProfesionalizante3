<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Http\Requests\RangoFechasRequest;
use App\Models\Turno;
use App\Repositories\TurnoRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ProfesionalAgendaController extends Controller
{
    public function __construct(private TurnoRepositoryInterface $turnos) {}

    /**
     * Agenda propia de la profesional autenticada, agrupada por fecha, con
     * los turnos de una semana (por defecto la actual) — incluye los de un
     * combo mixto donde atiende la otra categoría (RF-P01).
     */
    public function index(RangoFechasRequest $request): Response
    {
        $validated = $request->validated();

        $desde = isset($validated['desde'])
            ? Carbon::createFromFormat('Y-m-d', $validated['desde'])->startOfDay()
            : Carbon::today()->startOfWeek();

        $hasta = isset($validated['hasta'])
            ? Carbon::createFromFormat('Y-m-d', $validated['hasta'])->startOfDay()
            : $desde->copy()->addDays(6);

        $profesional = $request->user();

        $turnosPorFecha = $this->turnos->listarPorProfesional($profesional, $desde, $hasta)
            ->groupBy(fn (Turno $turno) => $turno->fecha->toDateString())
            ->map(fn (Collection $turnos) => $turnos->map($this->presentar(...))->values())
            ->sortKeys();

        return Inertia::render('Profesional/Agenda/Index', [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'turnosPorFecha' => $turnosPorFecha,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentar(Turno $turno): array
    {
        return [
            'id' => $turno->id,
            'clienta' => $turno->clienta->only(['nombre', 'apellido']),
            'servicio' => $turno->nombreParaMostrar(),
            'esCombo' => $turno->combo_id !== null,
            // Para un combo, las filas de turno_servicio son la asignación de
            // profesional por servicio del combo (RF-C06), no adicionales
            // reales — solo se muestran como tales en un servicio suelto.
            'adicionales' => $turno->combo_id
                ? []
                : $turno->adicionales->map(fn ($adicional) => $adicional->servicio->nombre)->values(),
            'a_domicilio' => $turno->a_domicilio,
            'direccion' => $turno->direccion,
            'precio_total' => $turno->precio_total,
            'hora_inicio' => substr($turno->hora_inicio, 0, 5),
            'hora_fin' => substr($turno->hora_fin, 0, 5),
            'estado' => $turno->estado->value,
            'motivo_cancelacion' => $turno->motivo_cancelacion,
            'puedeConfirmar' => $turno->estado === EstadoTurno::Pendiente,
            'puedeAtender' => $turno->estado === EstadoTurno::Confirmado,
            'puedeCancelar' => $turno->estaActivo(),
            'puedeReprogramar' => $turno->estaActivo(),
        ];
    }
}
