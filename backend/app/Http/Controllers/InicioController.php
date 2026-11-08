<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    /**
     * Página de inicio. Sin sesión muestra la bienvenida con los accesos a
     * iniciar sesión y registrarse; con sesión lleva a la pantalla principal
     * del rol, ya que login y registro redirigen a "/" (RF-02, RF-03).
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario) {
            return Inertia::render('Welcome', [
                'appName' => config('app.name'),
            ]);
        }

        return match ($usuario->rol) {
            Rol::Administradora => redirect()->route('admin.agenda.index'),
            Rol::Profesional => redirect()->route('profesional.agenda.index'),
            Rol::Clienta => redirect()->route('servicios.index'),
        };
    }
}
