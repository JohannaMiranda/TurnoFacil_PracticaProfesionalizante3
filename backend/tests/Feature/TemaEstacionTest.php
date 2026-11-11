<?php

namespace Tests\Feature;

use Tests\TestCase;

class TemaEstacionTest extends TestCase
{
    /**
     * El script de detección de la estación va en el <head> antes de los
     * estilos, para fijar data-estacion antes de que se dibuje la página.
     */
    public function test_la_plantilla_detecta_la_estacion_antes_de_cargar_los_estilos(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $script = strpos($html, "setAttribute('data-estacion'");
        $estilos = strpos($html, '<link rel="stylesheet"') ?: strpos($html, '@vite/client') ?: strpos($html, 'app.css');

        $this->assertNotFalse($script, 'La plantilla no incluye el script de detección de la estación.');
        $this->assertNotFalse($estilos, 'La plantilla no carga los estilos.');
        $this->assertLessThan($estilos, $script, 'El script de la estación tiene que ir antes de los estilos.');
        $this->assertLessThan(strpos($html, '</head>'), $script);
    }

    /**
     * En local se puede forzar la estación con ?estacion= para probar y
     * mostrar los cuatro temas.
     */
    public function test_en_local_se_puede_forzar_la_estacion(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->get('/login')->assertSee('var permiteForzar = true;', false);
    }

    /**
     * En producción el parámetro ?estacion= se ignora: el tema sale siempre
     * de la fecha del dispositivo.
     */
    public function test_en_produccion_no_se_puede_forzar_la_estacion(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/login?estacion=invierno')->assertSee('var permiteForzar = false;', false);
    }

    /**
     * No se guarda ninguna elección de tema en el navegador.
     */
    public function test_no_guarda_la_estacion_en_el_navegador(): void
    {
        $html = $this->get('/login')->getContent();

        $this->assertStringNotContainsString('localStorage', $html);
        $this->assertStringNotContainsString('document.cookie', $html);
    }
}
