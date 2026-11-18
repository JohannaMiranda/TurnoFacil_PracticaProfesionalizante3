<?php

namespace Tests\Feature\Turnos;

use App\Models\Servicio;
use App\Models\Usuario;
use App\Services\ReservaTurnoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Mockery\MockInterface;
use Tests\TestCase;

class ReservaTurnoServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * El controlador recibe el servicio por inyección de dependencias: se
     * puede sustituir en el contenedor y la reserva se delega en él.
     */
    public function test_el_controlador_delega_la_reserva_en_el_servicio_inyectado(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create();

        $this->mock(ReservaTurnoService::class, function (MockInterface $mock) use ($clienta, $servicio) {
            $mock->shouldReceive('reservar')
                ->once()
                ->withArgs(fn (Usuario $usuario, array $datos) => $usuario->is($clienta) && $datos['servicio_id'] === $servicio->id);
        });

        $response = $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ]);

        $response->assertRedirect(route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => '2026-10-12']));
        Carbon::setTestNow();
    }

    /**
     * La validación vive en ReservarTurnoRequest: sin datos no se llega al servicio.
     */
    public function test_la_validacion_corta_antes_de_llamar_al_servicio(): void
    {
        $this->mock(ReservaTurnoService::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('reservar');
        });

        $response = $this->actingAs(Usuario::factory()->create())->post('/turnos', []);

        $response->assertSessionHasErrors(['servicio_id', 'combo_id', 'fecha', 'hora_inicio']);
    }
}
