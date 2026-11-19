<?php

namespace App\Models;

use Database\Factories\MensajeDirectoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje del chat individual entre una clienta y una profesional.
 */
#[Fillable(['clienta_id', 'profesional_id', 'autor_id', 'texto', 'leido_en'])]
class MensajeDirecto extends Model
{
    /** @use HasFactory<MensajeDirectoFactory> */
    use HasFactory;

    protected $table = 'mensajes_directos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leido_en' => 'datetime',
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
     * @return BelongsTo<Usuario, $this>
     */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'profesional_id');
    }

    /**
     * Quien escribió el mensaje (la clienta o la profesional).
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'autor_id');
    }
}
