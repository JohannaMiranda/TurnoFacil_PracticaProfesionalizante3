<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Motivo opcional al cancelar un turno desde la administradora o la profesional.
 */
class CancelarTurnoRequest extends FormRequest
{
    /**
     * El acceso por rol lo resuelve el middleware de la ruta.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'motivo_cancelacion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
