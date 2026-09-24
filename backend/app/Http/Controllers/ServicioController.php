<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServicioController extends Controller
{
    /**
     * Muestra el formulario de alta de servicio (RF-04).
     */
    public function create(): Response
    {
        return Inertia::render('Servicios/Crear');
    }

    /**
     * Da de alta un nuevo servicio en el catálogo (RF-04).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('servicios', 'nombre')->where('activo', true),
            ],
            'duracion_minutos' => ['required', 'integer', 'min:1'],
            'precio' => ['required', 'numeric', 'min:0'],
        ]);

        Servicio::create([
            ...$validated,
            'activo' => true,
        ]);

        return redirect()->route('servicios.create');
    }
}
