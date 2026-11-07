<?php

namespace App\Models;

use App\Enums\CategoriaServicio;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'categoria', 'duracion_min', 'duracion_max', 'es_adicional', 'precio', 'activo'])]
class Servicio extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categoria' => CategoriaServicio::class,
            'duracion_min' => 'integer',
            'duracion_max' => 'integer',
            'es_adicional' => 'boolean',
            'precio' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    /**
     * Turnos que reservaron este servicio como principal.
     *
     * @return HasMany<Turno, $this>
     */
    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class);
    }

    /**
     * Profesionales que ofrecen este servicio (RF-M05).
     *
     * @return BelongsToMany<Usuario, $this>
     */
    public function profesionales(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'profesional_servicio', 'servicio_id', 'usuario_id');
    }

    /**
     * Combos que incluyen este servicio.
     *
     * @return BelongsToMany<Combo, $this>
     */
    public function combos(): BelongsToMany
    {
        return $this->belongsToMany(Combo::class, 'combo_servicio');
    }
}
