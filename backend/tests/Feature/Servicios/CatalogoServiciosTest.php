<?php

namespace Tests\Feature\Servicios;

use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogoServiciosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-07: la clienta ve el catálogo de servicios activos con su duración y precio.
     */
    public function test_una_clienta_ve_el_catalogo_de_servicios_activos(): void
    {
        Servicio::factory()->create([
            'nombre' => 'Esmaltado tradicional',
            'duracion_min' => 30,
            'duracion_max' => 30,
            'precio' => 3500,
        ]);
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Servicios/Catalogo')
            ->has('servicios', 1)
            ->where('servicios.0.nombre', 'Esmaltado tradicional')
            ->where('servicios.0.duracion_min', 30)
            ->where('servicios.0.duracion_max', 30)
        );
    }

    /**
     * RF-07: los servicios dados de baja no aparecen en el catálogo.
     */
    public function test_los_servicios_inactivos_no_aparecen_en_el_catalogo(): void
    {
        Servicio::factory()->create(['nombre' => 'Servicio activo']);
        Servicio::factory()->inactivo()->create(['nombre' => 'Servicio dado de baja']);
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('servicios', 1)
            ->where('servicios.0.nombre', 'Servicio activo')
        );
    }

    /**
     * RF-07: el catálogo queda vacío cuando no hay servicios activos configurados.
     */
    public function test_el_catalogo_esta_vacio_sin_servicios_activos(): void
    {
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/servicios');

        $response->assertInertia(fn (Assert $page) => $page->has('servicios', 0));
    }

    /**
     * RF-07: el listado coincide exactamente con los servicios activos configurados,
     * ordenados por nombre e incluyendo su precio.
     */
    public function test_el_catalogo_lista_todos_los_servicios_activos_ordenados_por_nombre(): void
    {
        Servicio::factory()->create(['nombre' => 'Pedicura spa', 'precio' => 5200]);
        Servicio::factory()->create(['nombre' => 'Esmaltado tradicional', 'precio' => 3500]);
        Servicio::factory()->create(['nombre' => 'Manicura semipermanente', 'precio' => 4200]);
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('servicios', 3)
            ->where('servicios.0.nombre', 'Esmaltado tradicional')
            ->where('servicios.1.nombre', 'Manicura semipermanente')
            ->where('servicios.2.nombre', 'Pedicura spa')
            ->where('servicios.0.precio', '3500.00')
        );
    }

    /**
     * RF-07: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $response = $this->get('/servicios');

        $response->assertRedirect(route('login'));
    }
}
