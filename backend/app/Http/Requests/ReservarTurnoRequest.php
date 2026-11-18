<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de la reserva de un turno (RF-10): servicio suelto con adicionales
 * o combo, con profesional opcional, domicilio y servicio ajeno.
 */
class ReservarTurnoRequest extends FormRequest
{
    /**
     * La ruta ya exige sesión iniciada (middleware `auth`).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            // ->where('es_adicional', 0): no se puede pasar `false` acá — Laravel
            // castea el valor a string para el DSL de la regla "exists", y
            // (string) false es "" (no "0"), lo que rompe la comparación.
            'servicio_id' => ['required_without:combo_id', 'nullable', Rule::exists('servicios', 'id')->where('activo', true)->where('es_adicional', 0)],
            'combo_id' => ['required_without:servicio_id', 'nullable', Rule::exists('combos', 'id')->where('activo', true)],
            'profesional_id' => ['nullable', Rule::exists('usuarios', 'id')],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'adicionales' => ['array'],
            'adicionales.*' => [Rule::exists('servicios', 'id')->where('activo', true)->where('es_adicional', true)],
            'a_domicilio' => ['boolean'],
            'direccion' => ['required_if:a_domicilio,true', 'nullable', 'string', 'max:255'],
            'servicio_ajeno' => ['boolean'],
        ];
    }
}
