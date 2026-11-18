<?php

namespace Tests\Feature\Turnos;

use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Regresión: varias pantallas reciben su propia prop `fecha` (la fecha
 * elegida). La fecha efectiva del negocio viaja en `fechaEfectiva`; si ambas
 * compartieran nombre, la de la pantalla pisaría a la compartida y el
 * frontend perdería `hoy` (sin `min` en el selector de fecha) y `ahora`.
 */
class FechaEfectivaNoSePisaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00', 'America/Argentina/Buenos_Aires'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_la_pantalla_de_horarios_conserva_la_fecha_efectiva_y_su_propia_fecha(): void
    {
        $servicio = Servicio::factory()->create();

        $this->actingAs(Usuario::factory()->create())
            ->get("/reservar/{$servicio->id}/horarios?fecha=2026-10-12")
            ->assertInertia(fn (Assert $page) => $page
                ->where('fecha', '2026-10-12')
                ->where('fechaEfectiva.hoy', '2026-10-05')
                ->has('fechaEfectiva.ahora'));
    }

    public function test_el_formulario_de_reprogramar_conserva_la_fecha_efectiva_y_su_propia_fecha(): void
    {
        $clienta = Usuario::factory()->create();
        $turno = Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
            'hora_fin' => '11:00',
        ]);

        $this->actingAs($clienta)
            ->get("/turnos/{$turno->id}/reprogramar")
            ->assertInertia(fn (Assert $page) => $page
                ->where('fecha', '2026-10-12')
                ->where('fechaEfectiva.hoy', '2026-10-05')
                ->has('fechaEfectiva.ahora'));
    }
}
