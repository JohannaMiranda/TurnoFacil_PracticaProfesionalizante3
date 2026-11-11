<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Las animaciones de resources/css/app.css tienen que ser livianas: la
 * decoración por estación de la bienvenida corre en bucle infinito y, si
 * anima propiedades que obligan a repintar (filter, blur, box-shadow...),
 * puede colgar el navegador. Por eso los @keyframes solo pueden tocar
 * transform y opacity, y prefers-reduced-motion tiene que apagarlas.
 */
class AnimacionesLivianasTest extends TestCase
{
    public function test_los_keyframes_solo_animan_transform_y_opacity(): void
    {
        preg_match_all('/@keyframes\s+([\w-]+)\s*\{((?:[^{}]*\{[^{}]*\})*)[^{}]*\}/', $this->css(), $bloques, PREG_SET_ORDER);

        $this->assertNotEmpty($bloques, 'No se encontraron @keyframes en app.css.');

        foreach ($bloques as [, $nombre, $cuerpo]) {
            preg_match_all('/([\w-]+)\s*:/', $cuerpo, $propiedades);

            foreach (array_unique($propiedades[1]) as $propiedad) {
                $this->assertContains(
                    $propiedad,
                    ['transform', 'opacity'],
                    "La animación $nombre anima \"$propiedad\"; usá solo transform y opacity.",
                );
            }
        }
    }

    public function test_las_animaciones_infinitas_se_apagan_con_movimiento_reducido(): void
    {
        $css = $this->css();

        $this->assertStringContainsString('infinite', $css);
        $this->assertMatchesRegularExpression(
            '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{[^@]*\.decoracion-estacion[^}]*animation:\s*none/',
            $css,
            'Con prefers-reduced-motion la decoración por estación tiene que quedar sin animación.',
        );
    }

    public function test_la_decoracion_se_pausa_con_la_pestana_oculta(): void
    {
        $this->assertMatchesRegularExpression(
            '/\.decoracion-estacion\.pausada[^{]*\{[^}]*animation-play-state:\s*paused/',
            $this->css(),
        );
        $this->assertStringContainsString(
            'visibilitychange',
            file_get_contents($this->raiz().'/resources/js/Pages/Welcome.vue'),
        );
    }

    private function css(): string
    {
        return file_get_contents($this->raiz().'/resources/css/app.css');
    }

    private function raiz(): string
    {
        return realpath(__DIR__.'/../..');
    }
}
