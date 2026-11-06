<?php

namespace Tests\Feature\Servicios;

use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AltaServicioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-04: la administradora da de alta un servicio con datos válidos.
     */
    public function test_una_administradora_da_de_alta_un_servicio_con_datos_validos(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 30,
            'precio' => 3500,
        ]);

        $response->assertRedirect(route('servicios.create'));

        $this->assertDatabaseHas('servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_min' => 30,
            'duracion_max' => 30,
            'activo' => true,
        ]);
    }

    /**
     * RF-04: una clienta no puede dar de alta servicios.
     */
    public function test_una_clienta_no_puede_dar_de_alta_un_servicio(): void
    {
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 30,
            'precio' => 3500,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('servicios', ['nombre' => 'Esmaltado tradicional']);
    }

    /**
     * RF-04: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $response = $this->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 30,
            'precio' => 3500,
        ]);

        $response->assertRedirect(route('login'));
    }

    /**
     * RF-04: el nombre es obligatorio.
     */
    public function test_no_da_de_alta_un_servicio_sin_nombre(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            'nombre' => '',
            'duracion_minutos' => 30,
            'precio' => 3500,
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertSame(0, Servicio::count());
    }

    /**
     * RF-04: la duración debe ser un entero mayor a 0.
     */
    public function test_no_da_de_alta_un_servicio_con_duracion_invalida(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 0,
            'precio' => 3500,
        ]);

        $response->assertSessionHasErrors('duracion_minutos');
        $this->assertSame(0, Servicio::count());
    }

    /**
     * RF-04: el precio no puede ser negativo.
     */
    public function test_no_da_de_alta_un_servicio_con_precio_negativo(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 30,
            'precio' => -1,
        ]);

        $response->assertSessionHasErrors('precio');
        $this->assertSame(0, Servicio::count());
    }

    /**
     * RF-04: no se permite repetir el nombre de un servicio ya activo.
     */
    public function test_no_da_de_alta_un_servicio_con_nombre_duplicado_entre_activos(): void
    {
        Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 30,
            'precio' => 3500,
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertSame(1, Servicio::where('nombre', 'Esmaltado tradicional')->count());
    }

    /**
     * RF-04: sí se permite reutilizar el nombre de un servicio dado de baja.
     */
    public function test_permite_reutilizar_el_nombre_de_un_servicio_inactivo(): void
    {
        Servicio::factory()->inactivo()->create(['nombre' => 'Esmaltado tradicional']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            'nombre' => 'Esmaltado tradicional',
            'duracion_minutos' => 30,
            'precio' => 3500,
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Servicio::where('nombre', 'Esmaltado tradicional')->count());
    }
}
