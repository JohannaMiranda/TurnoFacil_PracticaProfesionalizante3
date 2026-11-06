<?php

namespace Tests\Feature\Turnos;

use App\Enums\EstadoTurno;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservarTurnoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs: fija el "ahora" para las reglas de horario pasado.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-10: la reserva crea un turno pendiente asociado a la clienta, el servicio y el horario elegido.
     */
    public function test_la_clienta_reserva_un_horario_libre_como_turno_pendiente(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60, 'precio' => 2500]);
        $this->franjaLunes('09:00', '12:00');

        $response = $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ]);

        $response->assertRedirect(route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => '2026-10-12']));
        $this->assertSame(1, Turno::count());

        $turno = Turno::firstOrFail();
        $this->assertSame($clienta->id, $turno->clienta_id);
        $this->assertSame($servicio->id, $turno->servicio_id);
        $this->assertSame('2026-10-12', $turno->fecha->toDateString());
        $this->assertSame('10:00', $turno->hora_inicio);
        $this->assertSame('11:00', $turno->hora_fin);
        $this->assertSame('2500.00', $turno->precio_servicio);
        $this->assertSame(EstadoTurno::Pendiente, $turno->estado);
    }

    /**
     * RF-10: si dos clientas piden el mismo horario, solo la primera se concreta.
     */
    public function test_no_reserva_un_horario_que_otra_clienta_ya_tomó(): void
    {
        $primera = Usuario::factory()->create();
        $segunda = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00');
        $datos = ['servicio_id' => $servicio->id, 'fecha' => '2026-10-12', 'hora_inicio' => '10:00'];

        $this->actingAs($primera)->post('/turnos', $datos)->assertSessionHasNoErrors();

        $this->actingAs($segunda)->post('/turnos', $datos)->assertSessionHasErrors('hora_inicio');
        $this->assertSame(1, Turno::count());
    }

    /**
     * RF-10: no se reserva un horario que se superpone parcialmente con un turno vigente.
     */
    public function test_no_reserva_un_horario_que_se_superpone_con_un_turno_vigente(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00');
        $this->turnoVigente($servicio, '10:00', '10:30', EstadoTurno::Pendiente);

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '09:30',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame(1, Turno::count());
    }

    /**
     * RF-12: un turno cancelado no impide reservar el mismo horario.
     */
    public function test_un_turno_cancelado_no_impide_reservar_el_horario(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00');
        $this->turnoVigente($servicio, '10:00', '11:00', EstadoTurno::Cancelado);

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Turno::count());
    }

    /**
     * RF-10: no se reserva en el pasado.
     */
    public function test_no_reserva_un_horario_ya_pasado(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00');

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-05',
            'hora_inicio' => '09:00',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame(0, Turno::count());
    }

    /**
     * RF-07: un servicio dado de baja no admite reservas.
     */
    public function test_no_reserva_un_servicio_inactivo(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->inactivo()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00');

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasErrors('servicio_id');

        $this->assertSame(0, Turno::count());
    }

    private function franjaLunes(string $horaInicio, string $horaFin): void
    {
        Disponibilidad::create([
            'profesional_id' => Usuario::factory()->administradora()->create()->id,
            'dia_semana' => 'lunes',
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
        ]);
    }

    private function turnoVigente(Servicio $servicio, string $horaInicio, string $horaFin, EstadoTurno $estado): void
    {
        Turno::factory()->create([
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'estado' => $estado,
        ]);
    }
}
