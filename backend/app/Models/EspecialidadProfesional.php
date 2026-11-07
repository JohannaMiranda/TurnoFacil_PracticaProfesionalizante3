<?php

namespace App\Models;

use App\Enums\CategoriaServicio;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['usuario_id', 'categoria'])]
class EspecialidadProfesional extends Model
{
    use HasFactory;

    /**
     * Nombre de tabla explícito: la pluralización automática de Eloquent no
     * conoce las reglas del español.
     */
    protected $table = 'profesional_especialidad';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categoria' => CategoriaServicio::class,
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
