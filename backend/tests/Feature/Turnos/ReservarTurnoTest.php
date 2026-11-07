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
     * RF-10: la reserva crea un turno pendiente asociado a la clienta, la
     * profesional, el servicio y el horario elegido.
     */
    public function test_la_clienta_reserva_un_horario_libre_como_turno_pendiente(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60, 'precio' => 2500]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);

        $response = $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ]);

        $response->assertRedirect(route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => '2026-10-12']));
        $this->assertSame(1, Turno::count());

        $turno = Turno::firstOrFail();
        $this->assertSame($clienta->id, $turno->clienta_id);
        $this->assertSame($profesional->id, $turno->profesional_id);
        $this->assertSame($servicio->id, $turno->servicio_id);
        $this->assertSame('2026-10-12', $turno->fecha->toDateString());
        $this->assertSame('10:00', $turno->hora_inicio);
        $this->assertSame('11:00', $turno->hora_fin);
        $this->assertSame('2500.00', $turno->precio_servicio);
        $this->assertSame('2500.00', $turno->precio_total);
        $this->assertSame(60, $turno->duracion_total);
        $this->assertSame(EstadoTurno::Pendiente, $turno->estado);
    }

    /**
     * RF-10: si dos clientas piden el mismo horario con la misma profesional, solo la primera se concreta.
     */
    public function test_no_reserva_un_horario_que_otra_clienta_ya_tomó(): void
    {
        $primera = Usuario::factory()->create();
        $segunda = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00', $servicio);
        $datos = ['servicio_id' => $servicio->id, 'fecha' => '2026-10-12', 'hora_inicio' => '10:00'];

        $this->actingAs($primera)->post('/turnos', $datos)->assertSessionHasNoErrors();

        $this->actingAs($segunda)->post('/turnos', $datos)->assertSessionHasErrors('hora_inicio');
        $this->assertSame(1, Turno::count());
    }

    /**
     * RF-T01: dos profesionales distintas pueden atender a la misma hora.
     */
    public function test_dos_profesionales_distintas_pueden_atender_a_la_misma_hora(): void
    {
        $primera = Usuario::factory()->create();
        $segunda = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesionalA = $this->franjaLunes('09:00', '12:00', $servicio);
        $profesionalB = $this->franjaLunes('09:00', '12:00', $servicio);

        $datos = ['servicio_id' => $servicio->id, 'fecha' => '2026-10-12', 'hora_inicio' => '10:00'];

        $this->actingAs($primera)->post('/turnos', [...$datos, 'profesional_id' => $profesionalA->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($segunda)->post('/turnos', [...$datos, 'profesional_id' => $profesionalB->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Turno::count());
        $this->assertSame(
            [$profesionalA->id, $profesionalB->id],
            Turno::orderBy('id')->pluck('profesional_id')->all()
        );
    }

    /**
     * RF-R02: con "cualquiera disponible" (sin elegir profesional), el sistema
     * asigna a la primera profesional libre entre las que ofrecen el servicio.
     */
    public function test_cualquiera_disponible_asigna_una_profesional_libre(): void
    {
        $primera = Usuario::factory()->create();
        $segunda = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesionalA = $this->franjaLunes('09:00', '12:00', $servicio);
        $profesionalB = $this->franjaLunes('09:00', '12:00', $servicio);

        $datos = ['servicio_id' => $servicio->id, 'fecha' => '2026-10-12', 'hora_inicio' => '10:00'];

        // Sin profesional_id (cualquiera disponible): la primera reserva toma
        // una de las dos profesionales; la segunda, al mismo horario, tiene
        // que caer en la otra (ambas están libres a esa hora).
        $this->actingAs($primera)->post('/turnos', $datos)->assertSessionHasNoErrors();
        $this->actingAs($segunda)->post('/turnos', $datos)->assertSessionHasNoErrors();

        $this->assertSame(2, Turno::count());
        $asignadas = Turno::pluck('profesional_id')->sort()->values()->all();
        $this->assertSame([$profesionalA->id, $profesionalB->id], $asignadas);
    }

    /**
     * RF-10: no se reserva un horario que se superpone parcialmente con un turno vigente de la misma profesional.
     */
    public function test_no_reserva_un_horario_que_se_superpone_con_un_turno_vigente(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $this->turnoVigente($servicio, $profesional, '10:00', '10:30', EstadoTurno::Pendiente);

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'profesional_id' => $profesional->id,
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
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $this->turnoVigente($servicio, $profesional, '10:00', '11:00', EstadoTurno::Cancelado);

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'profesional_id' => $profesional->id,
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
        $this->franjaLunes('09:00', '12:00', $servicio);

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
        $this->franjaLunes('09:00', '12:00', $servicio);

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasErrors('servicio_id');

        $this->assertSame(0, Turno::count());
    }

    /**
     * RF-M01: no se puede reservar con una profesional que no ofrece el servicio elegido.
     */
    public function test_no_reserva_con_una_profesional_que_no_ofrece_el_servicio(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $this->franjaLunes('09:00', '12:00', $servicio);
        $otraProfesional = Usuario::factory()->profesional()->create();

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'profesional_id' => $otraProfesional->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasErrors('profesional_id');

        $this->assertSame(0, Turno::count());
    }

    /**
     * RF-S03/RF-S06: el precio y la duración total suman los adicionales
     * elegidos (caso de aceptación del documento: servicio principal +
     * nail art + a domicilio).
     */
    public function test_la_reserva_suma_el_precio_y_la_duracion_de_los_adicionales(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create([
            'duracion_min' => 60, 'duracion_max' => 60, 'precio' => 20000,
        ]);
        $nailArt = Servicio::factory()->create([
            'categoria' => 'unas', 'es_adicional' => true,
            'duracion_min' => 15, 'duracion_max' => 15, 'precio' => 3000,
        ]);
        $aDomicilio = Servicio::factory()->create([
            'categoria' => 'unas', 'es_adicional' => true,
            'duracion_min' => 30, 'duracion_max' => 30, 'precio' => 2000,
        ]);
        $this->franjaLunes('09:00', '12:00', $servicio);

        $this->actingAs($clienta)->post('/turnos', [
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
            'adicionales' => [$nailArt->id, $aDomicilio->id],
        ])->assertSessionHasNoErrors();

        $turno = Turno::firstOrFail();
        $this->assertSame('25000.00', $turno->precio_total);
        $this->assertSame(105, $turno->duracion_total);
        $this->assertSame('11:45', $turno->hora_fin);
        $this->assertSame(2, $turno->adicionales()->count());
        $this->assertSame(['3000.00', '2000.00'], $turno->adicionales()->pluck('precio')->all());
    }

    /**
     * @return Usuario la profesional sembrada, para usar como $profesional_id en los tests
     */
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

    private function turnoVigente(Servicio $servicio, Usuario $profesional, string $horaInicio, string $horaFin, EstadoTurno $estado): void
    {
        Turno::factory()->create([
            'servicio_id' => $servicio->id,
            'profesional_id' => $profesional->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'estado' => $estado,
        ]);
    }
}
