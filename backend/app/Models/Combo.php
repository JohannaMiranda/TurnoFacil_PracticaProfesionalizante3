<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
