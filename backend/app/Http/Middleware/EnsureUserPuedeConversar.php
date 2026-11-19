<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserPuedeConversar
{
    /**
     * Los chats individuales son entre una clienta y una profesional: la
     * administradora no participa (tiene su propio chat interno con las
     * profesionales).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(in_array($request->user()?->rol, [Rol::Clienta, Rol::Profesional], true), 403);

        return $next($request);
    }
}
