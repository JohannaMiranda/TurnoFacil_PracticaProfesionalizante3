<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Muestra el formulario de registro (RF-01).
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Registro');
    }

    /**
     * Registra una nueva clienta, inicia su sesión y la redirige (RF-01).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'apellido' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:usuarios,email'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        try {
            $usuario = Usuario::create([
                'nombre' => $validated['nombre'],
                'apellido' => $validated['apellido'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'] ?? null,
                'password' => $validated['password'],
                'rol' => Rol::Clienta,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dos registros concurrentes con el mismo email: la validacion de
            // arriba (SELECT) no alcanza a bloquear la segunda insercion antes
            // de que la primera confirme (RF-01, RNF-10: nunca un error 500 crudo).
            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => 'email']),
            ]);
        }

        event(new Registered($usuario));

        Auth::login($usuario);

        return redirect('/');
    }
}
