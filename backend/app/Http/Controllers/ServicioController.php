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

    /**
     * Da de baja lógica un servicio: deja de listarse para nuevas reservas pero
     * conserva su historial de turnos (RF-06). Nunca se elimina físicamente: la
     * clave foránea de `turnos.servicio_id` ya lo impide (restrictOnDelete).
     */
    public function destroy(Servicio $servicio): RedirectResponse
    {
        $servicio->update(['activo' => false]);

        return redirect()->route('servicios.create');
    }
}
