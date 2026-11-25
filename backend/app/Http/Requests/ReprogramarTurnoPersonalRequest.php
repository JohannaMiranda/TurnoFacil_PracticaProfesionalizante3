<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Nueva fecha y hora al reprogramar un turno desde la administradora o la profesional.
 */
class ReprogramarTurnoPersonalRequest extends FormRequest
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
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ];
    }
}
