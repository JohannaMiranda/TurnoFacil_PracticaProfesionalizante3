<?php

namespace App\Http\Requests;

use App\Enums\CategoriaServicio;
use App\Enums\DiaSemana;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos de una franja horaria al editarla (RF-H02).
 */
class ActualizarDisponibilidadRequest extends FormRequest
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
            'categoria' => ['required', Rule::enum(CategoriaServicio::class)],
            'dia_semana' => ['required', Rule::enum(DiaSemana::class)],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'permite_combo_mixto' => ['boolean'],
            'solo_combos' => ['boolean'],
        ];
    }
}
