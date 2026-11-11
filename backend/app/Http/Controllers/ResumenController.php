<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use App\Models\Usuario;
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
     * servicios más solicitados, ingreso estimado y desglose por profesional
     * (RF-17, RF-A02).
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
            ->with(['servicio:id,nombre', 'combo:id,nombre'])
            ->get();

        $turnosPorEstado = collect(EstadoTurno::cases())
            ->mapWithKeys(fn (EstadoTurno $estado) => [
                $estado->value => $turnos->where('estado', $estado)->count(),
            ]);

        // Un turno de combo guarda en servicio_id solo un servicio de
        // referencia (RF-C04): se agrupa por combo, no por ese servicio. La
        // clave distingue un combo y un servicio que comparten id.
        $serviciosMasSolicitados = $turnos
            ->groupBy(fn (Turno $turno) => $turno->combo_id ? "combo-{$turno->combo_id}" : "servicio-{$turno->servicio_id}")
            ->map(fn (Collection $turnosDelGrupo, string $clave) => [
                'clave' => $clave,
                'servicio_id' => $turnosDelGrupo->first()->combo_id ? null : $turnosDelGrupo->first()->servicio_id,
                'combo_id' => $turnosDelGrupo->first()->combo_id,
                'esCombo' => $turnosDelGrupo->first()->combo_id !== null,
                'servicio' => $turnosDelGrupo->first()->nombreParaMostrar(),
                'cantidad' => $turnosDelGrupo->count(),
            ])
            ->sortByDesc('cantidad')
            ->values();

        return Inertia::render('Admin/Resumen/Index', [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'turnosPorEstado' => $turnosPorEstado,
            'serviciosMasSolicitados' => $serviciosMasSolicitados,
            'ingresoEstimado' => $this->ingresoEstimado($turnos),
            'resumenPorProfesional' => $this->resumenPorProfesional($desde, $hasta),
        ]);
    }

    /**
     * @param  Collection<int, Turno>  $turnos
     */
    private function ingresoEstimado(Collection $turnos): string
    {
        return number_format(
            (float) $turnos->where('estado', EstadoTurno::Atendido)->sum('precio_total'),
            2,
            '.',
            '',
        );
    }

    /**
     * Cantidad de turnos e ingreso estimado por profesional activa en el
     * rango (RF-A02): cada una cuenta los turnos propios y, en un combo
     * mixto, también los que atiende como la otra categoría
     * (`Turno::deProfesional()`, RF-C06).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function resumenPorProfesional(Carbon $desde, Carbon $hasta): Collection
    {
        return Usuario::profesionales()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(function (Usuario $profesional) use ($desde, $hasta) {
                $turnosDeElla = Turno::deProfesional($profesional)
                    ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
                    ->get();

                return [
                    'profesional_id' => $profesional->id,
                    'profesional' => "{$profesional->nombre} {$profesional->apellido}",
                    'cantidad' => $turnosDeElla->count(),
                    'ingresoEstimado' => $this->ingresoEstimado($turnosDeElla),
                ];
            });
    }
}
