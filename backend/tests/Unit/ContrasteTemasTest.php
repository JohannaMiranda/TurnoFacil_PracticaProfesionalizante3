<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifica que las cuatro paletas de resources/css/app.css cumplan
 * contraste WCAG 2.1 nivel AA: 4,5:1 para texto (1.4.3) y 3:1 para el
 * borde de los controles (1.4.11). Si un color cambia y deja de cumplir,
 * hay que ajustar la paleta, no el umbral.
 */
class ContrasteTemasTest extends TestCase
{
    private const ESTACIONES = ['primavera', 'verano', 'otono', 'invierno'];

    /**
     * Pares [frente, fondo, contraste mínimo] que la interfaz usa juntos.
     */
    private const PARES = [
        ['texto', 'fondo', 4.5],
        ['texto', 'superficie', 4.5],
        ['texto', 'superficie-suave', 4.5],
        ['texto-suave', 'fondo', 4.5],
        ['texto-suave', 'superficie', 4.5],
        ['primario-texto', 'primario', 4.5],
        ['acento', 'fondo', 4.5],
        ['acento', 'superficie', 4.5],
        ['peligro', 'fondo', 4.5],
        ['peligro', 'superficie', 4.5],
        ['peligro-texto', 'peligro', 4.5],
        ['exito-texto', 'exito-fondo', 4.5],
        ['borde', 'fondo', 3.0],
        ['borde', 'superficie', 3.0],
    ];

    /**
     * @return array<string, array{string, string, string, float}>
     */
    public static function paresPorEstacion(): array
    {
        $casos = [];

        foreach (self::ESTACIONES as $estacion) {
            foreach (self::PARES as [$frente, $fondo, $minimo]) {
                $casos["$estacion: $frente / $fondo"] = [$estacion, $frente, $fondo, $minimo];
            }
        }

        return $casos;
    }

    #[DataProvider('paresPorEstacion')]
    public function test_el_par_cumple_el_contraste_minimo(string $estacion, string $frente, string $fondo, float $minimo): void
    {
        $paleta = self::paletas()[$estacion];

        $this->assertArrayHasKey($frente, $paleta, "Falta --color-$frente en $estacion.");
        $this->assertArrayHasKey($fondo, $paleta, "Falta --color-$fondo en $estacion.");

        $contraste = self::contraste($paleta[$frente], $paleta[$fondo]);

        $this->assertGreaterThanOrEqual(
            $minimo,
            round($contraste, 2),
            sprintf('%s: %s (%s) sobre %s (%s) tiene contraste %.2f:1, mínimo %.1f:1.', $estacion, $frente, $paleta[$frente], $fondo, $paleta[$fondo], $contraste, $minimo),
        );
    }

    /**
     * Las cuatro estaciones definen exactamente los mismos tokens, para que
     * ninguna quede heredando por accidente un color de primavera.
     */
    public function test_las_cuatro_estaciones_definen_los_mismos_tokens(): void
    {
        $paletas = self::paletas();
        $tokens = array_keys($paletas['primavera']);
        sort($tokens);

        foreach (self::ESTACIONES as $estacion) {
            $propios = array_keys($paletas[$estacion]);
            sort($propios);

            $this->assertSame($tokens, $propios, "Los tokens de $estacion no coinciden con los de primavera.");
        }
    }

    /**
     * @return array<string, array<string, string>> estación => [token => #rrggbb]
     */
    private static function paletas(): array
    {
        static $paletas = null;

        if ($paletas !== null) {
            return $paletas;
        }

        $css = file_get_contents(__DIR__.'/../../resources/css/app.css');

        // Primavera es la paleta por defecto, en el bloque @theme.
        preg_match('/@theme(?:\s+static)?\s*\{(.*?)\n\}/s', $css, $tema);
        $paletas = ['primavera' => self::colores($tema[1] ?? '')];

        foreach (['verano', 'otono', 'invierno'] as $estacion) {
            preg_match("/:root\[data-estacion='$estacion'\]\s*\{(.*?)\}/s", $css, $bloque);
            $paletas[$estacion] = self::colores($bloque[1] ?? '');
        }

        return $paletas;
    }

    /**
     * @return array<string, string>
     */
    private static function colores(string $bloque): array
    {
        preg_match_all('/--color-([a-z-]+):\s*(#[0-9a-fA-F]{6})\s*;/', $bloque, $m, PREG_SET_ORDER);

        return array_column($m, 2, 1);
    }

    private static function contraste(string $a, string $b): float
    {
        [$claro, $oscuro] = [self::luminancia($a), self::luminancia($b)];

        return (max($claro, $oscuro) + 0.05) / (min($claro, $oscuro) + 0.05);
    }

    /**
     * Luminancia relativa según WCAG 2.1.
     */
    private static function luminancia(string $hex): float
    {
        $canales = array_map(
            fn (int $i) => hexdec(substr(ltrim($hex, '#'), $i, 2)) / 255,
            [0, 2, 4],
        );
        [$r, $g, $b] = array_map(
            fn (float $c) => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $canales,
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
