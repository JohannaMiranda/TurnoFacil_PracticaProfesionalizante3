<?php

namespace Tests\Feature\Turnos;

use App\Enums\EstadoTurno;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CancelarTurnoTest extends TestCase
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
     * RF-12: el turno pasa a cancelado y el horario vuelve a aparecer como disponible.
     */
    public function test_la_clienta_cancela_su_turno_y_el_horario_vuelve_a_quedar_libre(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-12', '10:00', '11:00', profesional: $profesional);

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/cancelar")
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(EstadoTurno::Cancelado, $turno->refresh()->estado);

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha=2026-10-12")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/Horarios')
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    /**
     * RF-12: también se cancela un turno ya confirmado.
     */
    public function test_cancela_un_turno_confirmado(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-12', '10:00', '11:00', EstadoTurno::Confirmado);

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/cancelar")->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Cancelado, $turno->refresh()->estado);
    }

    /**
     * RF-12: con menos de 2 horas de anticipación no se cancela.
     */
    public function test_no_cancela_con_menos_de_2_horas_de_anticipacion(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-05', '11:00', '12:00');

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/cancelar")
            ->assertSessionHasErrors('hora_inicio');

        $this->assertSame(EstadoTurno::Pendiente, $turno->refresh()->estado);
    }

    /**
     * RF-12: un turno atendido no se cancela.
     */
    public function test_no_cancela_un_turno_ya_atendido(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-12', '10:00', '11:00', EstadoTurno::Atendido);

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/cancelar")
            ->assertSessionHasErrors('hora_inicio');

        $this->assertSame(EstadoTurno::Atendido, $turno->refresh()->estado);
    }

    /**
     * RF-12: una clienta no puede cancelar un turno ajeno.
     */
    public function test_no_cancela_un_turno_de_otra_clienta(): void
    {
        $duena = Usuario::factory()->create();
        $intrusa = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($duena, $servicio, '2026-10-12', '10:00', '11:00');

        $this->actingAs($intrusa)->put("/turnos/{$turno->id}/cancelar")->assertForbidden();

        $this->assertSame(EstadoTurno::Pendiente, $turno->refresh()->estado);
    }

    private function franjaLunes(string $horaInicio, string $horaFin, Servicio $servicio): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach($servicio);

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => 'lunes',
            'categoria' => $servicio->categoria,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
        ]);

        return $profesional;
    }

    private function turnoPropio(
        Usuario $clienta,
        Servicio $servicio,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        EstadoTurno $estado = EstadoTurno::Pendiente,
        ?Usuario $profesional = null,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'profesional_id' => $profesional?->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'estado' => $estado,
        ]);
    }
}
