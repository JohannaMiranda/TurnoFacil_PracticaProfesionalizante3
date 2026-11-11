<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * El frontend no toma la fecha actual del dispositivo (new Date() sin
 * argumentos, Date.now()): usa la fecha efectiva que comparte el servidor
 * (props.fecha, composable useFechaEfectiva). Así la fecha simulada de la
 * presentación llega a todas las pantallas, y "hoy" coincide con el del
 * servidor aunque el dispositivo tenga otra fecha u otra zona horaria.
 */
class SinFechaDelDispositivoTest extends TestCase
{
    private const PATRON = '/new\s+Date\s*\(\s*\)|Date\.now\s*\(/';

    public function test_ninguna_vista_toma_la_fecha_actual_del_dispositivo(): void
    {
        $hallazgos = [];
        $raiz = realpath(__DIR__.'/../..');
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/resources/js'));

        foreach ($iterador as $archivo) {
            if (! $archivo->isFile() || ! in_array($archivo->getExtension(), ['vue', 'js'], true)) {
                continue;
            }

            foreach (file($archivo->getPathname()) as $numero => $linea) {
                $codigo = trim($linea);
                if (str_starts_with($codigo, '//') || str_starts_with($codigo, '*')) {
                    continue;
                }

                if (preg_match(self::PATRON, $linea)) {
                    $relativo = str_replace('\\', '/', substr($archivo->getPathname(), strlen($raiz) + 1));
                    $hallazgos[] = sprintf('%s:%d → %s', $relativo, $numero + 1, $codigo);
                }
            }
        }

        $this->assertSame(
            [],
            $hallazgos,
            "Usá useFechaEfectiva() en vez de la fecha del dispositivo:\n".implode("\n", $hallazgos),
        );
    }

    public function test_el_patron_distingue_la_fecha_actual_de_una_fecha_construida(): void
    {
        foreach (['const ahora = new Date();', 'new Date( )', 'const t = Date.now();'] as $codigo) {
            $this->assertMatchesRegularExpression(self::PATRON, $codigo);
        }

        foreach (['new Date(anio, mes - 1, dia)', 'new Date(`${props.desde}T00:00:00`)', 'new Date(recibidaMs)'] as $codigo) {
            $this->assertDoesNotMatchRegularExpression(self::PATRON, $codigo);
        }
    }
}
