<?php

namespace App\Http\Requests;

use App\Enums\CategoriaServicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Categoría opcional con la que se filtra el catálogo de servicios.
 */
class FiltroCatalogoRequest extends FormRequest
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
            'categoria' => ['nullable', Rule::enum(CategoriaServicio::class)],
        ];
    }
}
