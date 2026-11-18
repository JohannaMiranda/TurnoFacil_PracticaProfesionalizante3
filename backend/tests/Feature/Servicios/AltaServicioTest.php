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

        $response = $this->actingAs($administradora)->post('/servicios', $this->datosValidos());

        $response->assertRedirect(route('admin.servicios.index'));
        $response->assertSessionHas('exito');

        $this->assertDatabaseHas('servicios', [
            'nombre' => 'Esmaltado tradicional',
            'categoria' => 'unas',
            'duracion_min' => 30,
            'duracion_max' => 30,
            'es_adicional' => false,
            'activo' => true,
        ]);
    }

    /**
     * RF-04: una clienta no puede dar de alta servicios.
     */
    public function test_una_clienta_no_puede_dar_de_alta_un_servicio(): void
    {
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->post('/servicios', $this->datosValidos());

        $response->assertForbidden();
        $this->assertDatabaseMissing('servicios', ['nombre' => 'Esmaltado tradicional']);
    }

    /**
     * RF-04: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $response = $this->post('/servicios', $this->datosValidos());

        $response->assertRedirect(route('login'));
    }

    /**
     * RF-04: el nombre es obligatorio.
     */
    public function test_no_da_de_alta_un_servicio_sin_nombre(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            ...$this->datosValidos(),
            'nombre' => '',
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertSame(0, Servicio::count());
    }

    /**
     * RF-04: la duración mínima debe ser un entero mayor a 0.
     */
    public function test_no_da_de_alta_un_servicio_con_duracion_minima_invalida(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            ...$this->datosValidos(),
            'duracion_min' => 0,
        ]);

        $response->assertSessionHasErrors('duracion_min');
        $this->assertSame(0, Servicio::count());
    }

    /**
     * RF-S05: la duración máxima no puede ser menor a la mínima.
     */
    public function test_no_da_de_alta_un_servicio_con_duracion_maxima_menor_a_la_minima(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            ...$this->datosValidos(),
            'duracion_min' => 60,
            'duracion_max' => 30,
        ]);

        $response->assertSessionHasErrors('duracion_max');
        $this->assertSame(0, Servicio::count());
    }

    /**
     * RF-04: el precio no puede ser negativo.
     */
    public function test_no_da_de_alta_un_servicio_con_precio_negativo(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/servicios', [
            ...$this->datosValidos(),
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

        $response = $this->actingAs($administradora)->post('/servicios', $this->datosValidos());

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

        $response = $this->actingAs($administradora)->post('/servicios', $this->datosValidos());

        $response->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Servicio::where('nombre', 'Esmaltado tradicional')->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidos(): array
    {
        return [
            'nombre' => 'Esmaltado tradicional',
            'categoria' => 'unas',
            'duracion_min' => 30,
            'duracion_max' => 30,
            'es_adicional' => false,
            'precio' => 3500,
        ];
    }
}
