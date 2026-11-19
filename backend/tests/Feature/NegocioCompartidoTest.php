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
}
