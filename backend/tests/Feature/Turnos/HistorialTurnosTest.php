<?php

namespace Tests\Feature\Turnos;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HistorialTurnosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs: fija el "ahora" para la regla de las 2 horas.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-16: la clienta ve solo sus turnos, del más reciente al más antiguo.
     */
    public function test_muestra_solo_los_turnos_propios_del_mas_reciente_al_mas_antiguo(): void
    {
        $clienta = Usuario::factory()->create();
        $otra = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->turnoDe($clienta, $servicio, '2026-10-12', '10:00');
        $this->turnoDe($clienta, $servicio, '2026-10-05', '09:00');
        $this->turnoDe($clienta, $servicio, '2026-10-19', '09:00');
        $this->turnoDe($otra, $servicio, '2026-10-12', '11:00');

        $this->actingAs($clienta)
            ->get('/mis-turnos')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Turnos/Historial')
                ->has('turnos', 3)
                ->where('turnos.0.fecha', '2026-10-19')
                ->where('turnos.1.fecha', '2026-10-12')
                ->where('turnos.2.fecha', '2026-10-05'));
    }

    /**
     * RF-11/RF-12: la marca puedeCancelar sigue la misma regla de estado y anticipación.
     */
    public function test_marca_puede_cancelar_solo_en_turnos_pendientes_o_confirmados_con_2_horas(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->turnoDe($clienta, $servicio, '2026-10-19', '09:00', EstadoTurno::Pendiente);
        $this->turnoDe($clienta, $servicio, '2026-10-12', '10:00', EstadoTurno::Cancelado);
        $this->turnoDe($clienta, $servicio, '2026-10-05', '11:00', EstadoTurno::Pendiente);

        $this->actingAs($clienta)
            ->get('/mis-turnos')
            ->assertInertia(fn (Assert $page) => $page
                ->where('turnos.0.puedeCancelar', true)
                ->where('turnos.1.puedeCancelar', false)
                ->where('turnos.2.puedeCancelar', false));
    }

    /**
     * RF-16: el historial requiere sesión iniciada.
     */
    public function test_un_invitado_no_ve_el_historial(): void
    {
        $this->get('/mis-turnos')->assertRedirect('/login');
    }

    /**
     * RF-16: el historial muestra el precio total del turno (con adicionales
     * y recargo), no solo el del servicio base.
     */
    public function test_muestra_el_precio_total_del_turno(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['precio' => 16000]);
        $turno = $this->turnoDe($clienta, $servicio, '2026-10-12', '10:00');
        $turno->update(['precio_servicio' => 16000, 'precio_total' => 22000]);

        $this->actingAs($clienta)
            ->get('/mis-turnos')
            ->assertInertia(fn (Assert $page) => $page->where('turnos.0.precio_total', '22000.00'));
    }

    /**
     * RF-C04: un turno de combo se muestra con el nombre del combo, no con
     * el del servicio de referencia que guarda en servicio_id.
     */
    public function test_un_turno_de_combo_se_muestra_con_el_nombre_del_combo(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['nombre' => 'Semipermanente']);
        $combo = Combo::create([
            'nombre' => 'Combo manos y pies',
            'precio' => 27200,
            'duracion_minutos' => 120,
            'activo' => true,
            'creado_por' => Usuario::factory()->administradora()->create()->id,
        ]);
        $this->turnoDe($clienta, $servicio, '2026-10-12', '10:00')->update(['combo_id' => $combo->id]);

        $this->actingAs($clienta)
            ->get('/mis-turnos')
            ->assertInertia(fn (Assert $page) => $page->where('turnos.0.servicio', 'Combo manos y pies'));
    }

    private function turnoDe(
        Usuario $clienta,
        Servicio $servicio,
        string $fecha,
        string $horaInicio,
        EstadoTurno $estado = EstadoTurno::Pendiente,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => Carbon::createFromFormat('H:i', $horaInicio)->addHour()->format('H:i'),
            'estado' => $estado,
        ]);
    }
}
