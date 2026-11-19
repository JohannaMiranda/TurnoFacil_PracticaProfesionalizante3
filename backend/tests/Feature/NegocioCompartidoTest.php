<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NegocioCompartidoTest extends TestCase
{
    /**
     * Devolución de la demo: las clientas escriben al negocio por WhatsApp. El
     * número viaja a todas las pantallas como dato compartido.
     */
    public function test_el_whatsapp_del_negocio_se_comparte_con_el_frontend(): void
    {
        config(['turnofacil.whatsapp' => '543644683988']);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('negocio.whatsapp', '543644683988'));
    }

    public function test_el_numero_de_whatsapp_se_comparte_solo_con_digitos(): void
    {
        config(['turnofacil.whatsapp' => '+54 9 364 468-3988']);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('negocio.whatsapp', '5493644683988'));
    }

    public function test_sin_numero_configurado_el_whatsapp_queda_vacio(): void
    {
        config(['turnofacil.whatsapp' => '']);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('negocio.whatsapp', ''));
    }

    /**
     * Devolución de la demo: las clientas ven dónde queda el local.
     */
    public function test_la_ubicacion_del_local_se_comparte_con_el_frontend(): void
    {
        config(['turnofacil.ubicacion' => ['nombre' => 'Sho@', 'latitud' => '-25.9370093', 'longitud' => '-60.603598']]);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('negocio.ubicacion.nombre', 'Sho@')
            ->where('negocio.ubicacion.latitud', -25.9370093)
            ->where('negocio.ubicacion.longitud', -60.603598));
    }

    public function test_sin_coordenadas_la_ubicacion_queda_vacia(): void
    {
        config(['turnofacil.ubicacion' => ['nombre' => 'Sho@', 'latitud' => '', 'longitud' => '']]);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('negocio.ubicacion', null));
    }

    public function test_coordenadas_fuera_de_rango_no_generan_ubicacion(): void
    {
        config(['turnofacil.ubicacion' => ['nombre' => 'Sho@', 'latitud' => '250', 'longitud' => '-60.6']]);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('negocio.ubicacion', null));
    }
}
