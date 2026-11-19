<?php

use App\Http\Middleware\AplicarFechaSimulada;
use App\Http\Middleware\EnsureUserEsPersonal;
use App\Http\Middleware\EnsureUserIsAdministradora;
use App\Http\Middleware\EnsureUserIsProfesional;
use App\Http\Middleware\EnsureUserManagesCombos;
use App\Http\Middleware\EnsureUserPuedeConversar;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // AplicarFechaSimulada va antes que Inertia: las props compartidas
        // (incluida la fecha efectiva) se calculan con el reloj ya simulado.
        $middleware->web(append: [
            AplicarFechaSimulada::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->validateCsrfTokens(except: ['webhooks/mercadopago']);

        $middleware->alias([
            'administradora' => EnsureUserIsAdministradora::class,
            'profesional' => EnsureUserIsProfesional::class,
            'personal' => EnsureUserEsPersonal::class,
            'conversa' => EnsureUserPuedeConversar::class,
            'gestiona_combos' => EnsureUserManagesCombos::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
