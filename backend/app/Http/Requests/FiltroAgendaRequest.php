<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Filtros de la agenda de la administradora: rango de fechas y profesional.
 */
class FiltroAgendaRequest extends RangoFechasRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'profesional_id' => ['nullable', Rule::exists('usuarios', 'id')],
        ];
    }
}
