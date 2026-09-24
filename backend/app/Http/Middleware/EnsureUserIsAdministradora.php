<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdministradora
{
    /**
     * Rechaza el acceso a las secciones de gestión reservadas a la administradora.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->rol === Rol::Administradora, 403);

        return $next($request);
    }
}
