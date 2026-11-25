<?php

namespace App\Repositories;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Acceso a datos de los turnos: separa a los casos de uso (servicios y
 * controladores) de la forma en que se guardan y se consultan.
 */
interface TurnoRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Turno;

    public function buscar(int $id): ?Turno;

    /**
     * Si la profesional (como titular o como atendiendo un servicio de un
     * combo mixto) ya tiene un turno vigente (pendiente o confirmado) que se
     * superpone con el bloque pedido. El turno $excluido no cuenta.
     */
    public function haySuperposicion(Usuario $profesional, Carbon $fecha, string $horaInicio, string $horaFin, ?Turno $excluido = null): bool;

    public function cambiarEstado(Turno $turno, EstadoTurno $estado): Turno;

    /**
     * Turnos de la profesional entre dos fechas (inclusive), con lo necesario
     * para mostrarlos en su agenda, ordenados por hora de inicio.
     *
     * @return Collection<int, Turno>
     */
    public function listarPorProfesional(Usuario $profesional, Carbon $desde, Carbon $hasta): Collection;

    /**
     * Historial de la clienta, del más reciente al más antiguo.
     *
     * @return Collection<int, Turno>
     */
    public function listarPorClienta(Usuario $clienta): Collection;

    /**
     * Bloquea las franjas de atención del día de $fecha (de una profesional o
     * de todas) para serializar las reservas concurrentes. Va dentro de una transacción.
     */
    public function bloquearAgenda(Carbon $fecha, ?Usuario $profesional = null): void;
}
