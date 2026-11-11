<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Modo de fecha y hora simuladas para la presentación (SIMULAR_FECHA=true).
 *
 * En la sesión se guarda la diferencia en segundos entre la fecha elegida y
 * la real (offset), no una fecha fija: así la hora simulada sigue corriendo
 * desde el momento elegido. El middleware AplicarFechaSimulada la aplica en
 * cada petición con Carbon::setTestNow().
 */
class FechaSimulada
{
    /**
     * Zona horaria del negocio: la fecha elegida en la barra se interpreta en
     * esta zona, y con el modo activo toda la petición corre en ella.
     */
    public const ZONA = 'America/Argentina/Buenos_Aires';

    public const CLAVE_SESION = 'fecha_simulada_offset';

    /**
     * Atributo de la petición donde el middleware deja la fecha y hora
     * reales, antes de aplicar el offset.
     */
    public const ATRIBUTO_FECHA_REAL = 'fecha_real';

    public static function habilitada(): bool
    {
        return (bool) config('app.simular_fecha');
    }

    /**
     * Offset guardado en la sesión, en segundos; null si no hay simulación.
     */
    public static function offset(Request $request): ?int
    {
        $offset = $request->session()->get(self::CLAVE_SESION);

        return is_int($offset) ? $offset : null;
    }

    /**
     * Hay una simulación en curso: el modo está activo y la sesión tiene un
     * offset. Con el modo apagado, un offset guardado no cuenta.
     */
    public static function simulando(Request $request): bool
    {
        return self::habilitada() && self::offset($request) !== null;
    }

    /**
     * Fecha y hora reales de esta petición (sin el offset aplicado).
     */
    public static function fechaReal(Request $request): CarbonImmutable
    {
        return $request->attributes->get(self::ATRIBUTO_FECHA_REAL)
            ?? CarbonImmutable::now(self::ZONA);
    }
}
