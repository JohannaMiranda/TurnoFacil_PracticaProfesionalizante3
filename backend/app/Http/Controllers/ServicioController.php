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
     * Muestra el formulario de edición de un servicio (RF-05).
     */
    public function edit(Servicio $servicio): Response
    {
        return Inertia::render('Servicios/Editar', [
            'servicio' => $servicio,
        ]);
    }

    /**
     * Actualiza nombre, duración o precio de un servicio (RF-05).
     *
     * Los turnos ya reservados conservan su propio precio_servicio y hora_fin,
     * calculados al momento de la reserva, por lo que no se ven afectados.
     */
    public function update(Request $request, Servicio $servicio): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('servicios', 'nombre')->where('activo', true)->ignore($servicio),
            ],
            'duracion_minutos' => ['required', 'integer', 'min:1'],
            'precio' => ['required', 'numeric', 'min:0'],
        ]);

        $servicio->update($validated);

        return redirect()->route('servicios.edit', $servicio);
    }
}
