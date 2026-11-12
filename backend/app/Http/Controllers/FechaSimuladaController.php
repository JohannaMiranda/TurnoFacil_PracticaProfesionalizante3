<?php

namespace App\Http\Controllers;

use App\Support\FechaSimulada;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FechaSimuladaController extends Controller
{
    /**
     * "Ir a ese día": guarda en la sesión la diferencia entre la fecha y
     * hora elegidas (zona horaria del negocio) y las reales.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(FechaSimulada::habilitada(), 404);

        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],
            'hora' => ['required', 'date_format:H:i'],
        ]);

        $elegida = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$validated['fecha']} {$validated['hora']}", FechaSimulada::ZONA)
            ->startOfMinute();

        $request->session()->put(
            FechaSimulada::CLAVE_SESION,
            $elegida->getTimestamp() - FechaSimulada::fechaReal($request)->getTimestamp(),
        );

        return back();
    }

    /**
     * "Volver a hoy real": elimina el offset de la sesión.
     */
    public function destroy(Request $request): RedirectResponse
    {
        abort_unless(FechaSimulada::habilitada(), 404);

        $request->session()->forget(FechaSimulada::CLAVE_SESION);

        return back();
    }
}
