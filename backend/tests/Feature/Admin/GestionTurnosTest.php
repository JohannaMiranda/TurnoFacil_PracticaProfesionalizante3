<?php

namespace Tests\Feature\Admin;

use App\Enums\EstadoTurno;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GestionTurnosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs: para poder probar que, a diferencia de
        // RF-11/RF-12, la administradora no está sujeta a la anticipación de 2 h.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // --- confirmar (RF-13) ---

    public function test_confirma_un_turno_pendiente(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Pendiente);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/confirmar")
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(EstadoTurno::Confirmado, $turno->refresh()->estado);
    }

    public function test_no_confirma_un_turno_ya_confirmado(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Confirmado);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/confirmar")
            ->assertSessionHasErrors('estado');

        $this->assertSame(EstadoTurno::Confirmado, $turno->refresh()->estado);
    }

    public function test_una_clienta_no_puede_confirmar_turnos(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Pendiente);

        $this->actingAs(Usuario::factory()->create())
            ->put("/admin/turnos/{$turno->id}/confirmar")
            ->assertForbidden();
    }

    public function test_un_invitado_no_puede_confirmar_turnos(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Pendiente);

        $this->put("/admin/turnos/{$turno->id}/confirmar")->assertRedirect('/login');
    }

    // --- atender (RF-13) ---

    public function test_marca_como_atendido_un_turno_confirmado(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Confirmado);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/atender")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Atendido, $turno->refresh()->estado);
    }

    public function test_no_marca_como_atendido_un_turno_todavia_pendiente(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Pendiente);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/atender")
            ->assertSessionHasErrors('estado');

        $this->assertSame(EstadoTurno::Pendiente, $turno->refresh()->estado);
    }

    // --- cancelar (RF-13) ---

    public function test_cancela_un_turno_pendiente_con_motivo(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Pendiente);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/cancelar", ['motivo_cancelacion' => 'La clienta avisó por WhatsApp'])
            ->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame(EstadoTurno::Cancelado, $turno->estado);
        $this->assertSame('La clienta avisó por WhatsApp', $turno->motivo_cancelacion);
    }

    public function test_cancela_un_turno_confirmado_sin_motivo(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Confirmado);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/cancelar")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Cancelado, $turno->refresh()->estado);
    }

    public function test_no_cancela_un_turno_ya_atendido(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Atendido);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/cancelar")
            ->assertSessionHasErrors('estado');

        $this->assertSame(EstadoTurno::Atendido, $turno->refresh()->estado);
    }

    /**
     * RF-13: a diferencia de RF-12 (cancelación por la propia clienta), la
     * administradora puede cancelar un turno sin importar la anticipación.
     */
    public function test_cancela_un_turno_con_menos_de_2_horas_de_anticipacion(): void
    {
        $turno = $this->turno(fecha: '2026-10-05', horaInicio: '11:00', horaFin: '12:00');

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/cancelar")
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Cancelado, $turno->refresh()->estado);
    }

    // --- formulario y reprogramación (RF-13) ---

    public function test_muestra_los_horarios_libres_para_reprogramar(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($servicio, '2026-10-12', '10:00', '11:00', profesional: $profesional);

        $this->actingAs($this->administradora())
            ->get("/admin/turnos/{$turno->id}/reprogramar")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Turnos/Reprogramar')
                ->where('turno.id', $turno->id)
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    /**
     * Si el turno quedó pendiente de una fecha ya pasada (la clienta no se
     * presentó y la administradora todavía no lo gestionó), el formulario no
     * debe ofrecer por defecto esa fecha vencida: ofrecer un envío que siempre
     * fallaría la validación `after_or_equal:today` de reprogramar().
     */
    public function test_el_formulario_usa_hoy_si_la_fecha_del_turno_ya_paso(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($servicio, '2026-09-28', '09:00', '10:00', profesional: $profesional);

        $this->actingAs($this->administradora())
            ->get("/admin/turnos/{$turno->id}/reprogramar")
            ->assertInertia(fn (Assert $page) => $page->where('fecha', '2026-10-05'));
    }

    public function test_reprograma_un_turno_a_un_horario_libre(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($servicio, '2026-10-12', '09:00', '10:00', profesional: $profesional);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-19', 'hora_inicio' => '11:00'])
            ->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame('2026-10-19', $turno->fecha->toDateString());
        $this->assertSame('11:00', $turno->hora_inicio);
    }

    /**
     * RF-13: a diferencia de RF-11 (reprogramación por la propia clienta), la
     * administradora puede reprogramar sin importar la anticipación.
     */
    public function test_reprograma_con_menos_de_2_horas_de_anticipacion(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($servicio, '2026-10-05', '11:00', '12:00', profesional: $profesional);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-12', 'hora_inicio' => '10:00'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-10-12', $turno->refresh()->fecha->toDateString());
    }

    public function test_no_reprograma_a_un_horario_ocupado_por_otra_clienta(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turno($servicio, '2026-10-12', '09:00', '10:00', profesional: $profesional);
        $this->turno($servicio, '2026-10-12', '11:00', '12:00', profesional: $profesional);

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-12', 'hora_inicio' => '11:00'])
            ->assertSessionHasErrors('hora_inicio');

        $this->assertSame('09:00', $turno->refresh()->hora_inicio);
    }

    public function test_no_reprograma_un_turno_cancelado(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Cancelado, fecha: '2026-10-12', horaInicio: '09:00', horaFin: '10:00');
        $this->franjaLunes('09:00', '12:00');

        $this->actingAs($this->administradora())
            ->put("/admin/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-19', 'hora_inicio' => '11:00'])
            ->assertSessionHasErrors('hora_inicio');
    }

    public function test_una_clienta_no_puede_reprogramar_turnos_via_admin(): void
    {
        $turno = $this->turno(estado: EstadoTurno::Pendiente);

        $this->actingAs(Usuario::factory()->create())
            ->put("/admin/turnos/{$turno->id}/reprogramar", ['fecha' => '2026-10-19', 'hora_inicio' => '11:00'])
            ->assertForbidden();
    }

    private function administradora(): Usuario
    {
        return Usuario::factory()->administradora()->create();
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
        ?Servicio $servicio = null,
        string $fecha = '2026-10-12',
        string $horaInicio = '10:00',
        string $horaFin = '11:00',
        EstadoTurno $estado = EstadoTurno::Pendiente,
        ?Usuario $profesional = null,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profesional?->id,
            'servicio_id' => ($servicio ?? Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]))->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            // La duración real tiene que coincidir con hora_inicio/hora_fin
            // (el default de la factory es un valor al azar, no derivado de
            // estos parámetros): si no, horariosLibres() calcula mal al
            // reprogramar.
            'duracion_total' => (strtotime($horaFin) - strtotime($horaInicio)) / 60,
            'estado' => $estado,
        ]);
    }
}
