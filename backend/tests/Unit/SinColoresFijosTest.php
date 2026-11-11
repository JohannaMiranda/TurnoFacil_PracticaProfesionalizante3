<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Ninguna página ni componente usa colores fijos de Tailwind: todo sale de
 * los tokens de tema por estación de resources/css/app.css (bg-fondo,
 * text-texto-suave, border-borde, etc.). Si una pantalla nueva usa, por
 * ejemplo, bg-gray-100 o text-red-600, se vería igual en las cuatro
 * estaciones y podría no tener contraste en los temas oscuros.
 */
class SinColoresFijosTest extends TestCase
{
    private const PALETA_TAILWIND = 'white|black|slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';

    private const UTILIDADES_DE_COLOR = 'bg|text|border|ring|ring-offset|divide|outline|placeholder|from|via|to|fill|stroke|shadow|decoration|accent|caret';

    public function test_ninguna_vista_usa_colores_fijos_de_tailwind(): void
    {
        $patron = '/(?<![\w-])(?:[a-z-]+:)*(?:'.self::UTILIDADES_DE_COLOR.')-(?:'.self::PALETA_TAILWIND.')(?:-\d{2,3})?(?:\/\d+)?(?![\w-])/';
        $hallazgos = [];

        foreach ($this->archivosDeVistas() as $archivo) {
            foreach (file($archivo) as $numero => $linea) {
                if (preg_match_all($patron, $linea, $m)) {
                    $relativo = str_replace('\\', '/', substr($archivo, strlen($this->raiz()) + 1));
                    $hallazgos[] = sprintf('%s:%d → %s', $relativo, $numero + 1, implode(', ', array_unique($m[0])));
                }
            }
        }

        $this->assertSame(
            [],
            $hallazgos,
            "Hay colores fijos de Tailwind; usá los tokens de tema de resources/css/app.css:\n".implode("\n", $hallazgos),
        );
    }

    /**
     * El patrón detecta los casos típicos, incluidos variantes y opacidad.
     */
    public function test_el_patron_detecta_colores_fijos_y_respeta_los_tokens(): void
    {
        $patron = '/(?<![\w-])(?:[a-z-]+:)*(?:'.self::UTILIDADES_DE_COLOR.')-(?:'.self::PALETA_TAILWIND.')(?:-\d{2,3})?(?:\/\d+)?(?![\w-])/';

        foreach (['bg-gray-100', 'hover:bg-gray-100', 'text-white', 'border-red-600/50', 'focus:ring-blue-500'] as $fijo) {
            $this->assertMatchesRegularExpression($patron, "class=\"$fijo\"", "No detectó $fijo.");
        }

        foreach (['bg-fondo', 'text-texto-suave', 'border-borde', 'bg-primario', 'text-primario-texto', 'bg-peligro'] as $token) {
            $this->assertDoesNotMatchRegularExpression($patron, "class=\"$token\"", "Marcó como fijo el token $token.");
        }
    }

    /**
     * @return list<string>
     */
    private function archivosDeVistas(): array
    {
        $archivos = [];
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->raiz().'/resources/js'));

        foreach ($iterador as $archivo) {
            if ($archivo->isFile() && in_array($archivo->getExtension(), ['vue', 'js'], true)) {
                $archivos[] = $archivo->getPathname();
            }
        }

        $archivos[] = $this->raiz().'/resources/views/app.blade.php';

        return $archivos;
    }

    private function raiz(): string
    {
        return realpath(__DIR__.'/../..');
    }
}
