<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    /**
     * Agenda de la administradora, agrupada por fecha, con los turnos de una
     * semana (por defecto la actual) incluidos los cancelados, que se
     * distinguen visualmente en la vista en vez de ocultarse (RF-14).
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $desde = isset($validated['desde'])
            ? Carbon::createFromFormat('Y-m-d', $validated['desde'])->startOfDay()
            : Carbon::today()->startOfWeek();

        $hasta = isset($validated['hasta'])
            ? Carbon::createFromFormat('Y-m-d', $validated['hasta'])->startOfDay()
            : $desde->copy()->addDays(6);

        $turnosPorFecha = Turno::whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->with(['clienta:id,nombre,apellido', 'servicio:id,nombre'])
            ->orderBy('hora_inicio')
            ->get()
            ->groupBy(fn (Turno $turno) => $turno->fecha->toDateString())
            ->map(fn (Collection $turnos) => $turnos->map($this->presentar(...))->values())
            ->sortKeys();

        return Inertia::render('Admin/Agenda/Index', [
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
            'servicio' => $turno->servicio->nombre,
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
