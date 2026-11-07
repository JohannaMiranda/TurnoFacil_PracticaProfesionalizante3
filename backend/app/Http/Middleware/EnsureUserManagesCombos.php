<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserManagesCombos
{
    /**
     * Rechaza el acceso a la gestión de combos: la administradora y las
     * profesionales pueden crear/editar/desactivar combos (RF-C01); una
     * clienta, no.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            in_array($request->user()?->rol, [Rol::Administradora, Rol::Profesional], true),
            403,
        );

        return $next($request);
    }
}
