<?php

namespace App\Http\Requests;

use App\Enums\Rol;
use Illuminate\Validation\Rule;

/**
 * Datos de una franja horaria al crearla: suma la profesional a las reglas de edición.
 */
class GuardarDisponibilidadRequest extends ActualizarDisponibilidadRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'profesional_id' => ['required', Rule::exists('usuarios', 'id')->where('rol', Rol::Profesional->value)->where('activo', true)],
            ...parent::rules(),
        ];
    }
}
