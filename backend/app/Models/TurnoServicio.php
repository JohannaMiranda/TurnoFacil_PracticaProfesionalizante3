<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['turno_id', 'servicio_id', 'profesional_id', 'precio'])]
class TurnoServicio extends Model
{
    use HasFactory;

    /**
     * Nombre de tabla explícito: la pluralización automática de Eloquent
     * daría "turno_servicios", pero la tabla se creó en singular
     * (`turno_servicio`), igual que `profesional_servicio`.
     */
    protected $table = 'turno_servicio';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Turno, $this>
     */
    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    /**
     * @return BelongsTo<Servicio, $this>
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    /**
     * Profesional que realiza este servicio puntual del turno — distinta de
     * `turnos.profesional_id` en un combo mixto, donde dos profesionales
     * atienden categorías distintas del mismo turno (RF-C06).
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'profesional_id');
    }
}
