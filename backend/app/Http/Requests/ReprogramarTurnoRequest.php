<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación y autorización para reprogramar un turno propio (RF-11).
 */
class ReprogramarTurnoRequest extends FormRequest
{
    /**
     * Solo la clienta dueña del turno puede reprogramarlo (TurnoPolicy).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('gestionar', $this->route('turno')) ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ];
    }
}
