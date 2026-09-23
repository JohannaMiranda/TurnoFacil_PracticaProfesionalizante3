<?php

namespace App\Models;

use App\Enums\DiaSemana;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['administradora_id', 'dia_semana', 'hora_inicio', 'hora_fin'])]
class Disponibilidad extends Model
{
    use HasFactory;

    /**
     * Nombre de tabla explícito: la pluralización automática de Eloquent no
     * conoce las reglas del español ("Disponibilidad" -> "disponibilidads").
     */
    protected $table = 'disponibilidades';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dia_semana' => DiaSemana::class,
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function administradora(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'administradora_id');
    }
}
