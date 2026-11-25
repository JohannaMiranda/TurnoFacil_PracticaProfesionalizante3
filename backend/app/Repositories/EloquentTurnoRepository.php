<?php

namespace App\Repositories;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EloquentTurnoRepository implements TurnoRepositoryInterface
{
    public function crear(array $datos): Turno
    {
        return Turno::create($datos);
    }

    public function buscar(int $id): ?Turno
    {
        return Turno::find($id);
    }

    public function haySuperposicion(Usuario $profesional, Carbon $fecha, string $horaInicio, string $horaFin, ?Turno $excluido = null): bool
    {
        return Turno::deProfesional($profesional)
            ->where('fecha', $fecha->toDateString())
            ->whereIn('estado', [EstadoTurno::Pendiente, EstadoTurno::Confirmado])
            ->when($excluido, fn ($consulta) => $consulta->whereKeyNot($excluido->id))
            ->where('hora_inicio', '<', substr($horaFin, 0, 5))
            ->where('hora_fin', '>', substr($horaInicio, 0, 5))
            ->exists();
    }

    public function cambiarEstado(Turno $turno, EstadoTurno $estado): Turno
    {
        $turno->update(['estado' => $estado]);

        return $turno;
    }

    public function listarPorProfesional(Usuario $profesional, Carbon $desde, Carbon $hasta): Collection
    {
        return Turno::deProfesional($profesional)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->with(['clienta:id,nombre,apellido', 'servicio:id,nombre', 'combo:id,nombre', 'adicionales.servicio:id,nombre'])
            ->orderBy('hora_inicio')
            ->get();
    }

    public function listarPorClienta(Usuario $clienta): Collection
    {
        return Turno::where('clienta_id', $clienta->id)
            ->with(['servicio:id,nombre', 'combo:id,nombre'])
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get();
    }

    public function bloquearAgenda(Carbon $fecha, ?Usuario $profesional = null): void
    {
        Turno::bloquearAgenda($fecha, $profesional);
    }
}
