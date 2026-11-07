<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsProfesional
{
    /**
     * Rechaza el acceso al panel propio de la profesional (su agenda y la
     * gestión de sus propios turnos) a cualquier otro rol.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->rol === Rol::Profesional, 403);

        return $next($request);
    }
}
