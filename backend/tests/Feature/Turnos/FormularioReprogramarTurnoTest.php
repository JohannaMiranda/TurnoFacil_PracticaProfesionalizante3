<?php

namespace Tests\Feature\Turnos;

use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FormularioReprogramarTurnoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs: fija el "ahora" para que el turno de prueba quede en el futuro.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-11: por defecto, el formulario ofrece los horarios libres de la fecha actual del
     * turno, incluido el propio horario original (no se autobloquea).
     */
    public function test_muestra_los_horarios_libres_de_la_fecha_actual_del_turno(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-12', '10:00', '11:00', $profesional);

        $this->actingAs($clienta)
            ->get("/turnos/{$turno->id}/reprogramar")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Turnos/Reprogramar')
                ->where('turno.id', $turno->id)
                ->where('fecha', '2026-10-12')
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    /**
     * RF-11: se puede consultar una fecha distinta a la actual del turno.
     */
    public function test_permite_consultar_otra_fecha_por_query_string(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-12', '10:00', '11:00', $profesional);

        $this->actingAs($clienta)
            ->get("/turnos/{$turno->id}/reprogramar?fecha=2026-10-19")
            ->assertInertia(fn (Assert $page) => $page
                ->where('fecha', '2026-10-19')
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    /**
     * RF-11: si la fecha propia del turno ya pasó (p. ej. la clienta lo dejó
     * pendiente sin presentarse), el formulario no debe ofrecerla por defecto:
     * sería un envío que siempre fallaría la validación `after_or_equal:today`
     * de reprogramar().
     */
    public function test_usa_hoy_si_la_fecha_del_turno_ya_paso(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-09-28', '09:00', '10:00', $profesional);

        $this->actingAs($clienta)
            ->get("/turnos/{$turno->id}/reprogramar")
            ->assertInertia(fn (Assert $page) => $page->where('fecha', '2026-10-05'));
    }

    /**
     * RF-11: no se acepta una fecha pasada por query string.
     */
    public function test_no_acepta_una_fecha_pasada_por_query_string(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $turno = $this->turnoPropio($clienta, $servicio, '2026-10-12', '10:00', '11:00');

        $this->actingAs($clienta)
            ->get("/turnos/{$turno->id}/reprogramar?fecha=2026-10-04")
            ->assertSessionHasErrors('fecha');
    }

    /**
     * RF-11: una clienta no puede ver el formulario de un turno ajeno.
     */
    public function test_no_muestra_el_formulario_de_un_turno_de_otra_clienta(): void
    {
        $duena = Usuario::factory()->create();
        $intrusa = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $turno = $this->turnoPropio($duena, $servicio, '2026-10-12', '10:00', '11:00');

        $this->actingAs($intrusa)
            ->get("/turnos/{$turno->id}/reprogramar")
            ->assertForbidden();
    }

    /**
     * RF-11: el formulario requiere sesión iniciada.
     */
    public function test_un_invitado_no_ve_el_formulario(): void
    {
        $servicio = Servicio::factory()->create();
        $turno = $this->turnoPropio(Usuario::factory()->create(), $servicio, '2026-10-12', '10:00', '11:00');

        $this->get("/turnos/{$turno->id}/reprogramar")->assertRedirect('/login');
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
        ?Usuario $profesional = null,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'profesional_id' => $profesional?->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            // Ver nota equivalente en GestionTurnosTest: la duración real
            // tiene que coincidir con hora_inicio/hora_fin.
            'duracion_total' => (strtotime($horaFin) - strtotime($horaInicio)) / 60,
        ]);
    }
}
