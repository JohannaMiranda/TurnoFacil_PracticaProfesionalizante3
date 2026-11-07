<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserEsPersonal
{
    /**
     * Rechaza el acceso a las pantallas del "personal" (administradora o
     * profesional) — RF-CH01: una clienta nunca ve el chat interno.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(in_array($request->user()?->rol, [Rol::Administradora, Rol::Profesional], true), 403);

        return $next($request);
    }
}
