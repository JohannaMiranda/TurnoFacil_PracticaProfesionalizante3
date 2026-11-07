<?php

namespace Tests\Feature\Turnos;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReprogramarTurnoTest extends TestCase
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
     * RF-11: el turno se mueve a un horario libre y conserva su estado.
     */
    public function test_la_clienta_reprograma_su_turno_a_un_horario_libre(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, $profesional, '2026-10-12', '09:00', '10:00');

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-19',
            'hora_inicio' => '11:00',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $turno->refresh();
        $this->assertSame('2026-10-19', $turno->fecha->toDateString());
        $this->assertSame('11:00', $turno->hora_inicio);
        $this->assertSame('12:00', $turno->hora_fin);
        $this->assertSame(EstadoTurno::Pendiente, $turno->estado);
    }

    /**
     * RF-11: el nuevo horario puede solaparse con el horario original del propio turno.
     */
    public function test_el_turno_no_se_bloquea_a_si_mismo_al_reprogramarse(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, $profesional, '2026-10-12', '10:00', '11:00');

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:30',
        ])->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame('10:30', $turno->hora_inicio);
        $this->assertSame('11:30', $turno->hora_fin);
    }

    /**
     * RF-11: con menos de 2 horas de anticipación respecto del horario original, se rechaza.
     */
    public function test_no_reprograma_con_menos_de_2_horas_de_anticipacion(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, $profesional, '2026-10-05', '11:00', '12:00');

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasErrors('hora_inicio');

        $turno->refresh();
        $this->assertSame('2026-10-05', $turno->fecha->toDateString());
        $this->assertSame('11:00', $turno->hora_inicio);
    }

    /**
     * RF-11: exactamente 2 horas de anticipación alcanza.
     */
    public function test_reprograma_con_exactamente_2_horas_de_anticipacion(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, $profesional, '2026-10-05', '12:00', '13:00');

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-10-12', $turno->refresh()->fecha->toDateString());
    }

    /**
     * RF-10/RF-11: no se mueve a un horario ocupado por otra clienta.
     */
    public function test_no_reprograma_a_un_horario_ocupado_por_otra_clienta(): void
    {
        $clienta = Usuario::factory()->create();
        $otra = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, $profesional, '2026-10-12', '09:00', '10:00');
        $this->turnoPropio($otra, $servicio, $profesional, '2026-10-12', '11:00', '12:00');

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-12',
            'hora_inicio' => '11:00',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame('09:00', $turno->refresh()->hora_inicio);
    }

    /**
     * RF-11: un turno cancelado o atendido no se reprograma.
     */
    public function test_no_reprograma_un_turno_cancelado(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, $profesional, '2026-10-12', '09:00', '10:00', EstadoTurno::Cancelado);

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-19',
            'hora_inicio' => '11:00',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame('2026-10-12', $turno->refresh()->fecha->toDateString());
    }

    /**
     * RF-11: una clienta no puede reprogramar un turno ajeno.
     */
    public function test_no_reprograma_un_turno_de_otra_clienta(): void
    {
        $duena = Usuario::factory()->create();
        $intrusa = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($duena, $servicio, $profesional, '2026-10-12', '09:00', '10:00');

        $this->actingAs($intrusa)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-19',
            'hora_inicio' => '11:00',
        ])->assertForbidden();

        $this->assertSame('2026-10-12', $turno->refresh()->fecha->toDateString());
    }

    /**
     * RF-C03/RF-11: un turno de combo se reprograma respetando la duración
     * fija del combo, no la del servicio de referencia que guarda
     * `turnos.servicio_id` (bug encontrado: la pantalla de horarios para
     * reprogramar usaba siempre la lógica de servicio suelto, ver
     * docs/decisiones.md).
     */
    public function test_reprograma_un_turno_de_combo_respetando_su_duracion_fija(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioA = Servicio::factory()->create(['categoria' => 'unas', 'duracion_min' => 30, 'duracion_max' => 30]);
        $servicioB = Servicio::factory()->create(['categoria' => 'unas', 'duracion_min' => 30, 'duracion_max' => 30]);
        $administradora = Usuario::factory()->administradora()->create();
        $combo = Combo::create([
            'nombre' => 'Combo', 'precio' => 10000, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync([$servicioA->id, $servicioB->id]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicioA);
        $profesional->serviciosOfrecidos()->attach($servicioB);

        $turno = Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'profesional_id' => $profesional->id,
            'servicio_id' => $servicioA->id,
            'combo_id' => $combo->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '09:00',
            'hora_fin' => '11:00',
            'duracion_total' => 120,
            'estado' => EstadoTurno::Pendiente,
        ]);

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/reprogramar", [
            'fecha' => '2026-10-19',
            'hora_inicio' => '09:30',
        ])->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame('09:30', $turno->hora_inicio);
        // 120 minutos (duración fija del combo), no los 30 del servicio de referencia.
        $this->assertSame('11:30', $turno->hora_fin);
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
        Usuario $profesional,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        EstadoTurno $estado = EstadoTurno::Pendiente,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'profesional_id' => $profesional->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            // Ver nota equivalente en GestionTurnosTest: la duración real
            // tiene que coincidir con hora_inicio/hora_fin.
            'duracion_total' => (strtotime($horaFin) - strtotime($horaInicio)) / 60,
            'estado' => $estado,
        ]);
    }
}
