<?php

namespace App\Services;

use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Facades\DB;

/**
 * Casos de uso de los combos (RF-C01 a RF-C05): consultas, alta, edición,
 * baja lógica y habilitación. El precio de un combo es la suma de sus
 * servicios menos 20 % y su duración es fija de 2 horas.
 */
class ComboService
{
    private const DESCUENTO = 0.8;

    private const DURACION_MINUTOS = 120;

    /**
     * Todos los combos (activos e inactivos) con sus servicios.
     *
     * @return Collection<int, Combo>
     */
    public function listar(): Collection
    {
        return Combo::with('servicios')->orderBy('nombre')->get();
    }

    /**
     * Combos activos que la clienta puede elegir en el catálogo (RF-C04). Un
     * combo mixto aparece en las dos categorías.
     *
     * @return ColeccionBase<int, array<string, mixed>>
     */
    public function catalogo(): ColeccionBase
    {
        return Combo::where('activo', true)
            ->with('servicios:id,categoria')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'precio', 'duracion_minutos'])
            ->map(fn (Combo $combo) => [
                'id' => $combo->id,
                'nombre' => $combo->nombre,
                'precio' => $combo->precio,
                'duracion_minutos' => $combo->duracion_minutos,
                'categorias' => $combo->servicios->pluck('categoria')->unique()->values(),
            ]);
    }

    /**
     * Servicios principales activos entre los que se arma un combo.
     *
     * @return ColeccionBase<int, array<string, mixed>>
     */
    public function serviciosParaFormulario(): ColeccionBase
    {
        return Servicio::where('activo', true)
            ->where('es_adicional', false)
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'categoria', 'precio'])
            ->map(fn (Servicio $servicio) => [
                'id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'categoria' => $servicio->categoria->value,
                'precio' => $servicio->precio,
            ]);
    }

    /**
     * @param  array{nombre: string, servicios: array<int, int>}  $datos
     */
    public function crear(array $datos, Usuario $creadoPor): Combo
    {
        return DB::transaction(function () use ($datos, $creadoPor) {
            $combo = Combo::create([
                'nombre' => $datos['nombre'],
                'precio' => $this->precioPara($datos['servicios']),
                'duracion_minutos' => self::DURACION_MINUTOS,
                'activo' => true,
                'creado_por' => $creadoPor->id,
            ]);

            $combo->servicios()->sync($datos['servicios']);

            return $combo;
        });
    }

    /**
     * Los turnos ya reservados con este combo conservan su propio
     * precio_total y duracion_total, calculados al momento de la reserva.
     *
     * @param  array{nombre: string, servicios: array<int, int>}  $datos
     */
    public function actualizar(Combo $combo, array $datos): Combo
    {
        DB::transaction(function () use ($combo, $datos) {
            $combo->update([
                'nombre' => $datos['nombre'],
                'precio' => $this->precioPara($datos['servicios']),
            ]);

            $combo->servicios()->sync($datos['servicios']);
        });

        return $combo;
    }

    /**
     * Baja lógica: deja de ofrecerse en la reserva, pero los turnos ya
     * reservados conservan sus servicios y su precio (RF-C05).
     */
    public function darDeBaja(Combo $combo): void
    {
        $combo->update(['activo' => false]);
    }

    /**
     * Nombres de los servicios del combo que siguen dados de baja: con alguno
     * así no se puede habilitar, porque la clienta no podría reservarlo.
     *
     * @return ColeccionBase<int, string>
     */
    public function serviciosDeBaja(Combo $combo): ColeccionBase
    {
        $combo->load('servicios');

        return $combo->servicios->where('activo', false)->pluck('nombre');
    }

    public function habilitar(Combo $combo): void
    {
        $combo->update(['activo' => true]);
    }

    /**
     * @param  array<int, int>  $idsServicios
     */
    private function precioPara(array $idsServicios): float
    {
        return round(Servicio::whereIn('id', $idsServicios)->get()->sum('precio') * self::DESCUENTO, 2);
    }
}
