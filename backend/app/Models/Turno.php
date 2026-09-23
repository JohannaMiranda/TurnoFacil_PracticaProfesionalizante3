<?php

namespace App\Models;

use App\Enums\EstadoTurno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'clienta_id',
    'servicio_id',
    'fecha',
    'hora_inicio',
    'hora_fin',
    'precio_servicio',
    'estado',
    'motivo_cancelacion',
])]
class Turno extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'precio_servicio' => 'decimal:2',
            'estado' => EstadoTurno::class,
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function clienta(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'clienta_id');
    }

    /**
     * @return BelongsTo<Servicio, $this>
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }
}
