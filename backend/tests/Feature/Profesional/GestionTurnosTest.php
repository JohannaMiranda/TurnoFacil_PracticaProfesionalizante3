<?php

namespace Tests\Feature\Profesional;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Gestión de los turnos propios por la profesional (RF-P02): confirmar,
 * atender, cancelar y reprogramar — mismo criterio que
 * Admin/GestionTurnosTest, pero acotado a turnos propios (RF-P04).
 */
class GestionTurnosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // --- confirmar ---

    public function test_confirma_un_turno_propio_pendiente(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Pendiente);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/confirmar")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Confirmado, $turno->refresh()->estado);
    }

    public function test_no_confirma_un_turno_de_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();
        $turno = $this->turno($otra, estado: EstadoTurno::Pendiente);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/confirmar")
            ->assertForbidden();

        $this->assertSame(EstadoTurno::Pendiente, $turno->refresh()->estado);
    }

    public function test_no_confirma_un_turno_ya_confirmado(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Confirmado);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/confirmar")
            ->assertSessionHasErrors('estado');
    }

    public function test_una_clienta_no_puede_confirmar_turnos_de_una_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Pendiente);

        $this->actingAs(Usuario::factory()->create())
            ->put("/profesional/turnos/{$turno->id}/confirmar")
            ->assertForbidden();
    }

    public function test_una_administradora_no_puede_usar_las_rutas_del_panel_propio(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Pendiente);

        $this->actingAs(Usuario::factory()->administradora()->create())
            ->put("/profesional/turnos/{$turno->id}/confirmar")
            ->assertForbidden();
    }

    public function test_un_invitado_no_puede_confirmar_turnos(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Pendiente);

        $this->put("/profesional/turnos/{$turno->id}/confirmar")->assertRedirect('/login');
    }

    /**
     * RF-C06/RF-P04: en un combo mixto, la otra profesional (la que no quedó
     * como `turnos.profesional_id`) también puede confirmarlo.
     */
    public function test_la_otra_profesional_de_un_combo_mixto_tambien_puede_confirmarlo(): void
    {
        [$turno, , $profB] = $this->turnoDeComboMixto();

        $this->actingAs($profB)
            ->put("/profesional/turnos/{$turno->id}/confirmar")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Confirmado, $turno->refresh()->estado);
    }

    // --- atender ---

    public function test_marca_como_atendido_un_turno_propio_confirmado(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Confirmado);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/atender")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Atendido, $turno->refresh()->estado);
    }

    public function test_no_marca_como_atendido_un_turno_de_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();
        $turno = $this->turno($otra, estado: EstadoTurno::Confirmado);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/atender")
            ->assertForbidden();
    }

    // --- cancelar ---

    public function test_cancela_un_turno_propio_con_motivo(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, estado: EstadoTurno::Pendiente);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/cancelar", ['motivo_cancelacion' => 'La clienta avisó'])
            ->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame(EstadoTurno::Cancelado, $turno->estado);
        $this->assertSame('La clienta avisó', $turno->motivo_cancelacion);
    }

    public function test_no_cancela_un_turno_de_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();
        $turno = $this->turno($otra, estado: EstadoTurno::Pendiente);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/cancelar")
            ->assertForbidden();
    }

    /**
     * RF-13/RF-P02: igual que la administradora, no exige anticipación mínima.
     */
    public function test_cancela_un_turno_propio_con_menos_de_2_horas_de_anticipacion(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $turno = $this->turno($profesional, fecha: '2026-10-05', horaInicio: '11:00', horaFin: '12:00');

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/cancelar")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Cancelado, $turno->refresh()->estado);
    }

    // --- formulario y reprogramación ---

    public function test_muestra_los_horarios_libres_para_reprogramar_un_turno_propio(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($profesional, $servicio, '2026-10-12', '10:00', '11:00');

        $this->actingAs($profesional)
            ->get("/profesional/turnos/{$turno->id}/reprogramar")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profesional/Turnos/Reprogramar')
                ->where('turno.id', $turno->id)
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    public function test_no_muestra_el_formulario_de_un_turno_de_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();
        $turno = $this->turno($otra, estado: EstadoTurno::Pendiente);

        $this->actingAs($profesional)
            ->get("/profesional/turnos/{$turno->id}/reprogramar")
            ->assertForbidden();
    }

    public function test_reprograma_un_turno_propio_a_un_horario_libre(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($profesional, $servicio, '2026-10-12', '09:00', '10:00');

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-19', 'hora_inicio' => '11:00'])
            ->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame('2026-10-19', $turno->fecha->toDateString());
        $this->assertSame('11:00', $turno->hora_inicio);
    }

    public function test_no_reprograma_un_turno_de_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();
        $turno = $this->turno($otra, estado: EstadoTurno::Pendiente);

        $this->actingAs($profesional)
            ->put("/profesional/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-19', 'hora_inicio' => '11:00'])
            ->assertForbidden();
    }

    private function franjaLunes(string $horaInicio, string $horaFin, ?Servicio $servicio = null): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create();

        if ($servicio) {
            $profesional->serviciosOfrecidos()->attach($servicio);
        }

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => 'lunes',
            'categoria' => $servicio?->categoria ?? 'unas',
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
        ]);

        return $profesional;
    }

    private function turno(
        Usuario $profesional,
        ?Servicio $servicio = null,
        string $fecha = '2026-10-12',
        string $horaInicio = '10:00',
        string $horaFin = '11:00',
        EstadoTurno $estado = EstadoTurno::Pendiente,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profesional->id,
            'servicio_id' => ($servicio ?? Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]))->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'duracion_total' => (strtotime($horaFin) - strtotime($horaInicio)) / 60,
            'estado' => $estado,
        ]);
    }

    /**
     * @return array{0: Turno, 1: Usuario, 2: Usuario} [$turno, $profesionalA (referencia), $profesionalB (otra)]
     */
    private function turnoDeComboMixto(): array
    {
        $administradora = Usuario::factory()->administradora()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);
        $combo = Combo::create([
            'nombre' => 'Combo mixto', 'precio' => 24000, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync([$servicioUnas->id, $servicioPestanas->id]);

        $profA = Usuario::factory()->profesional()->create();
        $profB = Usuario::factory()->profesional()->create();

        $turno = Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profA->id,
            'servicio_id' => $servicioUnas->id,
            'combo_id' => $combo->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'duracion_total' => 120,
            'estado' => EstadoTurno::Pendiente,
        ]);
        $turno->adicionales()->create(['servicio_id' => $servicioUnas->id, 'profesional_id' => $profA->id, 'precio' => 10000]);
        $turno->adicionales()->create(['servicio_id' => $servicioPestanas->id, 'profesional_id' => $profB->id, 'precio' => 20000]);

        return [$turno, $profA, $profB];
    }
}
