<?php

namespace App\Http\Requests;

use App\Models\Combo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un combo (RF-C01, RF-C02): nombre único y al menos dos servicios activos.
 */
class GuardarComboRequest extends FormRequest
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
        $nombreUnico = Rule::unique('combos', 'nombre');

        $combo = $this->route('combo');

        if ($combo instanceof Combo) {
            $nombreUnico = $nombreUnico->ignore($combo);
        }

        return [
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'servicios' => ['required', 'array', 'min:2'],
            'servicios.*' => [Rule::exists('servicios', 'id')->where('activo', true)],
        ];
    }
}
