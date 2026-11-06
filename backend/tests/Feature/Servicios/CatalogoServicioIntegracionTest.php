<?php

namespace Tests\Feature\Servicios;

use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Cubre el gap de integración documentado en el issue #62: el alta (RF-04) y la
 * edición (RF-05) de un servicio se prueban por separado del catálogo (RF-07) en
 * cada test unitario/de feature de su propio módulo, pero ningún test recorre el
 * flujo completo end-to-end (POST/PUT /servicios → GET /servicios) en la misma
 * base de datos. Este archivo cierra esa brecha ahora que US-04, US-05 y US-07
 * conviven en `sprint3`.
 */
class CatalogoServicioIntegracionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-04 + RF-07: un servicio recién dado de alta aparece en el catálogo
     * visible para las clientas, con la duración y el precio con los que se creó.
     */
    public function test_un_servicio_dado_de_alta_aparece_en_el_catalogo_con_sus_valores(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->post('/servicios', $this->datosValidos());

        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Servicios/Catalogo')
            ->has('servicios', 1)
            ->where('servicios.0.nombre', 'Esmaltado tradicional')
            ->where('servicios.0.duracion_min', 30)
            ->where('servicios.0.duracion_max', 30)
            ->where('servicios.0.precio', '3500.00')
        );
    }

    /**
     * RF-05 + RF-07: el catálogo muestra los valores actualizados de un servicio
     * editado, para que las clientas vean los datos vigentes al reservar.
     */
    public function test_el_catalogo_muestra_los_valores_actualizados_tras_editar_un_servicio(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->post('/servicios', $this->datosValidos());
        $servicio = Servicio::where('nombre', 'Esmaltado tradicional')->firstOrFail();

        $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Esmaltado tradicional premium',
            'duracion_min' => 45,
            'duracion_max' => 45,
            'precio' => 4200,
        ]);

        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/servicios');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('servicios', 1)
            ->where('servicios.0.nombre', 'Esmaltado tradicional premium')
            ->where('servicios.0.duracion_min', 45)
            ->where('servicios.0.duracion_max', 45)
            ->where('servicios.0.precio', '4200.00')
        );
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
