<?php

namespace App\Http\Requests;

use App\Enums\CategoriaServicio;
use App\Models\Servicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un servicio (RF-04, RF-05, RF-S01, RF-S02). La duración es un
 * rango (mínimo y máximo, p. ej. "45 a 60 minutos"): la agenda bloquea el máximo (RF-S05).
 */
class GuardarServicioRequest extends FormRequest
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
        $nombreUnico = Rule::unique('servicios', 'nombre')->where('activo', true);

        $servicio = $this->route('servicio');

        if ($servicio instanceof Servicio) {
            $nombreUnico = $nombreUnico->ignore($servicio);
        }

        return [
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'categoria' => ['required', Rule::enum(CategoriaServicio::class)],
            'duracion_min' => ['required', 'integer', 'min:1'],
            'duracion_max' => ['required', 'integer', 'gte:duracion_min'],
            'es_adicional' => ['boolean'],
            'precio' => ['required', 'numeric', 'min:0'],
        ];
    }
}
