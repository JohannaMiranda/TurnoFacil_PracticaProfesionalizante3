<?php

namespace App\Http\Middleware;

use App\Support\FechaSimulada;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Con SIMULAR_FECHA=true, corre toda la petición en la zona horaria del
 * negocio y, si la sesión tiene un offset, con la fecha simulada
 * (Carbon::setTestNow): franjas libres, turnos pasados, días solo combos,
 * estado de los turnos, mensajes del chat, etc. Con el modo apagado no hace
 * nada, aunque la sesión tenga un offset guardado.
 *
 * Al terminar restaura el reloj y la zona horaria anteriores, para no
 * arrastrar la simulación fuera de la petición.
 */
class AplicarFechaSimulada
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! FechaSimulada::habilitada()) {
            return $next($request);
        }

        $relojAnterior = Carbon::getTestNow();
        $zonaAnterior = date_default_timezone_get();

        $fechaReal = CarbonImmutable::instance($relojAnterior ?? CarbonImmutable::now())->setTimezone(FechaSimulada::ZONA);
        $request->attributes->set(FechaSimulada::ATRIBUTO_FECHA_REAL, $fechaReal);

        date_default_timezone_set(FechaSimulada::ZONA);

        $offset = FechaSimulada::offset($request);
        if ($offset !== null) {
            Carbon::setTestNow($fechaReal->addSeconds($offset));
        }

        try {
            return $next($request);
        } finally {
            Carbon::setTestNow($relojAnterior);
            date_default_timezone_set($zonaAnterior);
        }
    }
}
