<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimularFechaRequest;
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
    public function store(SimularFechaRequest $request): RedirectResponse
    {
        abort_unless(FechaSimulada::habilitada(), 404);

        $validated = $request->validated();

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
