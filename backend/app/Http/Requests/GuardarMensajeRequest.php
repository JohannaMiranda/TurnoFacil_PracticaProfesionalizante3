<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Texto de un mensaje del chat interno o de la conversación individual.
 */
class GuardarMensajeRequest extends FormRequest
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
            'texto' => ['required', 'string', 'max:2000'],
        ];
    }
}
