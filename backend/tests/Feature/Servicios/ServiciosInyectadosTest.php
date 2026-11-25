<?php

namespace Tests\Feature\Servicios;

use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Services\ComboService;
use App\Services\ProfesionalService;
use App\Services\ServicioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Los controladores de servicios, combos y profesionales reciben su servicio
 * por constructor: se puede sustituir en el contenedor y la acción se delega en él.
 */
class ServiciosInyectadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_baja_de_un_servicio_se_delega_en_el_servicio_inyectado(): void
    {
        $servicio = Servicio::factory()->create();
        $this->mock(ServicioService::class, function (MockInterface $mock) use ($servicio) {
            $mock->shouldReceive('darDeBaja')->once()->withArgs(fn (Servicio $recibido) => $recibido->is($servicio));
        });

        $this->actingAs(Usuario::factory()->administradora()->create())
            ->delete(route('servicios.destroy', $servicio))
            ->assertRedirect(route('admin.servicios.index'));
    }

    public function test_la_baja_de_un_combo_se_delega_en_el_servicio_inyectado(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $combo = Combo::create(['nombre' => 'Combo prueba', 'precio' => 1000, 'duracion_minutos' => 120, 'activo' => true, 'creado_por' => $administradora->id]);
        $this->mock(ComboService::class, function (MockInterface $mock) use ($combo) {
            $mock->shouldReceive('darDeBaja')->once()->withArgs(fn (Combo $recibido) => $recibido->is($combo));
        });

        $this->actingAs($administradora)
            ->delete(route('combos.destroy', $combo))
            ->assertRedirect(route('combos.index'));
    }

    public function test_la_baja_de_una_profesional_se_delega_en_el_servicio_inyectado(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $this->mock(ProfesionalService::class, function (MockInterface $mock) use ($profesional) {
            $mock->shouldReceive('darDeBaja')->once()->withArgs(fn (Usuario $recibida) => $recibida->is($profesional));
        });

        $this->actingAs(Usuario::factory()->administradora()->create())
            ->delete(route('admin.profesionales.destroy', $profesional))
            ->assertRedirect(route('admin.profesionales.index'));
    }
}
