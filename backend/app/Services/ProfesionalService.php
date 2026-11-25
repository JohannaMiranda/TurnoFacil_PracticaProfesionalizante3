<?php

namespace App\Services;

use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Facades\DB;

/**
 * Casos de uso de la gestión de profesionales (RF-M01 a RF-M05). No puede
 * existir una profesional sin usuario: es la misma fila (ver docs/decisiones.md,
 * "Ampliación multi-profesional — modelo de datos").
 */
class ProfesionalService
{
    /**
     * Todas las profesionales (activas e inactivas) con sus especialidades.
     *
     * @return Collection<int, Usuario>
     */
    public function listar(): Collection
    {
        return Usuario::profesionales()
            ->with('especialidades')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Servicios activos entre los que se eligen los que ofrece una profesional.
     *
     * @return ColeccionBase<int, array<string, mixed>>
     */
    public function serviciosParaFormulario(): ColeccionBase
    {
        return Servicio::where('activo', true)
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'categoria'])
            ->map(fn (Servicio $servicio) => [
                'id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'categoria' => $servicio->categoria->value,
            ]);
    }

    /**
     * Crea su usuario de acceso (RF-M02), sus especialidades y los servicios que ofrece (RF-M05).
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Usuario
    {
        return DB::transaction(function () use ($datos) {
            $profesional = Usuario::create([
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'],
                'password' => $datos['password'],
                'rol' => Rol::Profesional,
            ]);

            $this->sincronizarEspecialidadesYServicios($profesional, $datos);

            return $profesional;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Usuario $profesional, array $datos): Usuario
    {
        DB::transaction(function () use ($profesional, $datos) {
            $profesional->update([
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
            ]);

            $this->sincronizarEspecialidadesYServicios($profesional, $datos);
        });

        return $profesional;
    }

    /**
     * Baja lógica: deja de aparecer en la reserva, pero conserva su historial de turnos (RF-M04).
     */
    public function darDeBaja(Usuario $profesional): void
    {
        $profesional->update(['activo' => false]);
    }

    /**
     * Solo se conservan los servicios que pertenecen a alguna de sus especialidades.
     *
     * @param  array<string, mixed>  $datos
     */
    private function sincronizarEspecialidadesYServicios(Usuario $profesional, array $datos): void
    {
        $profesional->especialidades()->delete();
        $profesional->especialidades()->createMany(
            collect($datos['especialidades'])->map(fn ($categoria) => ['categoria' => $categoria])->all()
        );

        $profesional->serviciosOfrecidos()->sync(
            Servicio::whereIn('id', $datos['servicios'] ?? [])
                ->whereIn('categoria', $datos['especialidades'])
                ->pluck('id')
                ->all()
        );
    }
}
