<?php

namespace App\Services;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso del catálogo de servicios (RF-04 a RF-06): consultas del
 * catálogo y de la gestión, alta, edición y baja lógica.
 */
class ServicioService
{
    /**
     * Servicios principales activos para que la clienta elija (RF-07). Los
     * adicionales no se listan: solo se suman a un servicio principal (RF-S03).
     *
     * @return Collection<int, Servicio>
     */
    public function catalogo(): Collection
    {
        return Servicio::where('activo', true)
            ->where('es_adicional', false)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'categoria', 'duracion_min', 'duracion_max', 'precio']);
    }

    /**
     * Servicios activos para la gestión de la administradora: los principales antes que los adicionales.
     *
     * @return Collection<int, Servicio>
     */
    public function paraGestion(): Collection
    {
        return Servicio::where('activo', true)
            ->orderBy('es_adicional')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'categoria', 'duracion_min', 'duracion_max', 'es_adicional', 'precio']);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Servicio
    {
        return DB::transaction(function () use ($datos) {
            $this->asegurarNombreUnicoEntreActivos($datos['nombre']);

            return Servicio::create([
                ...$datos,
                'activo' => true,
            ]);
        });
    }

    /**
     * Los turnos ya reservados conservan su propio precio_servicio y hora_fin,
     * calculados al momento de la reserva, por lo que no se ven afectados.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Servicio $servicio, array $datos): Servicio
    {
        DB::transaction(function () use ($servicio, $datos) {
            $this->asegurarNombreUnicoEntreActivos($datos['nombre'], $servicio);

            $servicio->update($datos);
        });

        return $servicio;
    }

    /**
     * Baja lógica: deja de listarse para nuevas reservas pero conserva su
     * historial de turnos (RF-06). Nunca se elimina físicamente: la clave
     * foránea de `turnos.servicio_id` ya lo impide (restrictOnDelete).
     */
    public function darDeBaja(Servicio $servicio): void
    {
        $servicio->update(['activo' => false]);
    }

    /**
     * Repite, con lockForUpdate() dentro de la transacción de escritura, la misma
     * comprobación de unicidad que ya hizo la validación de la request. La validación
     * corre antes de la transacción, así que dos requests concurrentes podrían pasarla
     * ambas para el mismo nombre; este segundo chequeo bloqueado cierra esa ventana.
     */
    private function asegurarNombreUnicoEntreActivos(string $nombre, ?Servicio $servicio = null): void
    {
        $conflicto = Servicio::where('nombre', $nombre)
            ->where('activo', true)
            ->when($servicio, fn ($query) => $query->where('id', '!=', $servicio->id))
            ->lockForUpdate()
            ->exists();

        throw_if($conflicto, ValidationException::withMessages([
            'nombre' => trans('validation.unique', ['attribute' => trans('validation.attributes.nombre')]),
        ]));
    }
}
