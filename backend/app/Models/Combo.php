<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['nombre', 'precio', 'duracion_minutos', 'activo', 'creado_por'])]
class Combo extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'duracion_minutos' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Servicios que incluye este combo (RF-C02).
     *
     * @return BelongsToMany<Servicio, $this>
     */
    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'combo_servicio');
    }

    /**
     * Usuaria (administradora o profesional) que creó este combo.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    /**
     * Turnos que reservaron este combo.
     *
     * @return HasMany<Turno, $this>
     */
    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class);
    }

    /**
     * Un combo mixto mezcla servicios de uñas y de pestañas y cejas, y lo
     * atienden dos profesionales a la vez, una por categoría (RF-C06).
     * Requiere `servicios` cargada.
     */
    public function esMixto(): bool
    {
        return $this->servicios->pluck('categoria')->unique()->count() > 1;
    }

    /**
     * Profesionales activas que ofrecen todos los servicios de este combo,
     * agrupadas por categoría (RF-C04, RF-C06): para un combo de una sola
     * categoría hay una única clave; para uno mixto, una por cada categoría
     * que mezcla, cada una con las candidatas que podrían atenderla.
     * Requiere `servicios` cargada.
     *
     * @return Collection<string, Collection<int, Usuario>>
     */
    public function candidatasPorCategoria(): Collection
    {
        return $this->servicios
            ->groupBy(fn (Servicio $servicio) => $servicio->categoria->value)
            ->map(fn (Collection $servicios) => $this->profesionalesQueOfrecenTodos($servicios));
    }

    /**
     * @param  Collection<int, Servicio>  $servicios
     * @return Collection<int, Usuario>
     */
    private function profesionalesQueOfrecenTodos(Collection $servicios): Collection
    {
        $ids = $servicios->pluck('id');

        return Usuario::profesionales()
            ->where('activo', true)
            ->get()
            ->filter(fn (Usuario $profesional) => $ids->diff($profesional->serviciosOfrecidos->pluck('id'))->isEmpty())
            ->sortBy('id')
            ->values();
    }
}
