<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ResumenController extends Controller
{
    /**
     * Resumen de actividad del negocio en un rango de fechas (por defecto, del
     * primer día del mes actual a hoy): cantidad de turnos por estado,
     * servicios más solicitados e ingreso estimado (RF-17).
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $desde = isset($validated['desde'])
            ? Carbon::createFromFormat('Y-m-d', $validated['desde'])->startOfDay()
            : Carbon::today()->startOfMonth();

        $hasta = isset($validated['hasta'])
            ? Carbon::createFromFormat('Y-m-d', $validated['hasta'])->startOfDay()
            : Carbon::today();

        $turnos = Turno::whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->with('servicio:id,nombre')
            ->get();

        $turnosPorEstado = collect(EstadoTurno::cases())
            ->mapWithKeys(fn (EstadoTurno $estado) => [
                $estado->value => $turnos->where('estado', $estado)->count(),
            ]);

        $serviciosMasSolicitados = $turnos
            ->groupBy('servicio_id')
            ->map(fn (Collection $turnosDelServicio) => [
                'servicio_id' => $turnosDelServicio->first()->servicio_id,
                'servicio' => $turnosDelServicio->first()->servicio->nombre,
                'cantidad' => $turnosDelServicio->count(),
            ])
            ->sortByDesc('cantidad')
            ->values();

        $ingresoEstimado = number_format(
            (float) $turnos->where('estado', EstadoTurno::Atendido)->sum('precio_servicio'),
            2,
            '.',
            '',
        );

        return Inertia::render('Admin/Resumen/Index', [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'turnosPorEstado' => $turnosPorEstado,
            'serviciosMasSolicitados' => $serviciosMasSolicitados,
            'ingresoEstimado' => $ingresoEstimado,
        ]);
    }
}
