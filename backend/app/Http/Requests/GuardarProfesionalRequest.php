<?php

namespace App\Http\Requests;

use App\Enums\CategoriaServicio;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una profesional (RF-M01, RF-M02, RF-M05). En el alta el celular y
 * la contraseña son obligatorios; en la edición (ruta con {profesional}) no se pide
 * contraseña y el celular es opcional.
 */
class GuardarProfesionalRequest extends FormRequest
{
    /**
     * Celular: dígitos, espacios y los símbolos habituales (+, -, paréntesis).
     */
    private const PATRON_TELEFONO = '/^[0-9+()\s-]{6,30}$/';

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
        $profesional = $this->route('profesional');

        $reglas = [
            'nombre' => ['required', 'string', 'max:255'],
            'apellido' => ['required', 'string', 'max:255'],
        ];

        if ($profesional instanceof Usuario) {
            $reglas['email'] = ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')->ignore($profesional)];
            $reglas['telefono'] = ['nullable', 'string', 'regex:'.self::PATRON_TELEFONO];
        } else {
            $reglas['email'] = ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')];
            $reglas['telefono'] = ['required', 'string', 'regex:'.self::PATRON_TELEFONO];
            $reglas['password'] = ['required', 'string', 'min:8'];
        }

        return [
            ...$reglas,
            'especialidades' => ['required', 'array', 'min:1'],
            'especialidades.*' => [Rule::enum(CategoriaServicio::class)],
            'servicios' => ['array'],
            'servicios.*' => [Rule::exists('servicios', 'id')->where('activo', true)],
        ];
    }
}
