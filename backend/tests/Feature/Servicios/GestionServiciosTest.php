<?php

namespace Tests\Feature\Servicios;

use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GestionServiciosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-04 a RF-06: la administradora ve todos los servicios activos,
     * incluidos los adicionales: primero los principales, después los
     * adicionales, cada grupo por nombre (la vista los agrupa por categoría).
     */
    public function test_la_administradora_ve_el_listado_de_servicios(): void
    {
        Servicio::factory()->create(['nombre' => 'Lifting de pestañas', 'categoria' => 'pestanas_cejas']);
        Servicio::factory()->create(['nombre' => 'Nail art en dos uñas', 'categoria' => 'unas', 'es_adicional' => true]);
        Servicio::factory()->create(['nombre' => 'Semipermanente', 'categoria' => 'unas']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->get('/admin/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Servicios/Index')
            ->has('servicios', 3)
            ->where('servicios.0.nombre', 'Lifting de pestañas')
            ->where('servicios.0.categoria', 'pestanas_cejas')
            ->where('servicios.1.nombre', 'Semipermanente')
            ->where('servicios.2.nombre', 'Nail art en dos uñas')
            ->where('servicios.2.es_adicional', true)
        );
    }

    /**
     * RF-06: los servicios dados de baja no aparecen en el listado.
     */
    public function test_los_servicios_dados_de_baja_no_aparecen(): void
    {
        Servicio::factory()->create(['nombre' => 'Servicio activo']);
        Servicio::factory()->inactivo()->create(['nombre' => 'Servicio dado de baja']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->get('/admin/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('servicios', 1)
            ->where('servicios.0.nombre', 'Servicio activo')
        );
    }

    /**
     * Solo la administradora gestiona el catálogo.
     */
    public function test_una_clienta_no_accede_al_listado_de_gestion(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs($clienta)->get('/admin/servicios')->assertForbidden();
    }

    /**
     * Solo la administradora gestiona el catálogo.
     */
    public function test_una_profesional_no_accede_al_listado_de_gestion(): void
    {
        $profesional = Usuario::factory()->profesional()->create();

        $this->actingAs($profesional)->get('/admin/servicios')->assertForbidden();
    }
}
