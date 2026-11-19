<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfesionalPerfilController extends Controller
{
    /**
     * Perfil de la profesional autenticada: sus datos de contacto, lo que
     * realiza (especialidades) y los servicios que ofrece.
     */
    public function __invoke(Request $request): Response
    {
        $profesional = $request->user()->load(['especialidades', 'serviciosOfrecidos']);

        return Inertia::render('Profesional/Perfil', [
            'perfil' => [
                'nombre' => $profesional->nombre,
                'apellido' => $profesional->apellido,
                'telefono' => $profesional->telefono,
                'email' => $profesional->email,
                'especialidades' => $profesional->especialidades
                    ->pluck('categoria')
                    ->map(fn ($categoria) => $categoria->value)
                    ->sort()
                    ->values(),
                'servicios' => $profesional->serviciosOfrecidos
                    ->sortBy('nombre')
                    ->map(fn (Servicio $servicio) => [
                        'id' => $servicio->id,
                        'nombre' => $servicio->nombre,
                        'categoria' => $servicio->categoria->value,
                    ])
                    ->values(),
            ],
        ]);
    }
}
