<?php

namespace Tests\Feature\Profesional;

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
 * Agenda propia de la profesional (RF-P01): solo sus propios turnos, del
 * mismo modo que Admin/AgendaControllerTest pero acotada a una sola
 * profesional — incluidos los turnos de un combo mixto donde atiende la
 * otra categoría.
 */
class AgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-P01: la agenda solo muestra los turnos propios de la semana, con
     * los datos básicos de cada uno.
     */
    public function test_una_profesional_ve_su_agenda_semanal(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $servicio = Servicio::factory()->create(['nombre' => 'Semipermanente']);
        $turno = $this->turno($profesional, $servicio, '2026-10-06', '10:00', '11:00');

        $this->actingAs($profesional)
            ->get('/mi-agenda')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profesional/Agenda/Index')
                ->where('desde', '2026-10-05')
                ->has('turnosPorFecha.2026-10-06', 1)
                ->where('turnosPorFecha.2026-10-06.0.id', $turno->id)
                ->where('turnosPorFecha.2026-10-06.0.servicio', 'Semipermanente'));
    }

    /**
     * RF-P01/RF-P04: la agenda de una profesional no incluye los turnos de otra.
     */
    public function test_no_incluye_turnos_de_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();
        $servicio = Servicio::factory()->create();
        $this->turno($otra, $servicio, '2026-10-06', '10:00', '11:00');

        $this->actingAs($profesional)
            ->get('/mi-agenda')
            ->assertInertia(fn (Assert $page) => $page->where('turnosPorFecha', []));
    }

    /**
     * RF-P01/RF-C06: un combo mixto lo atienden dos profesionales a la vez;
     * la que no quedó como `turnos.profesional_id` (la de mayor id) también
     * debe verlo en su propia agenda.
     */
    public function test_incluye_un_turno_de_combo_mixto_donde_es_la_otra_categoria(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas', 'precio' => 10000]);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas', 'precio' => 20000]);
        $combo = Combo::create([
            'nombre' => 'Combo mixto', 'precio' => 24000, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync([$servicioUnas->id, $servicioPestanas->id]);

        $profUnas = Usuario::factory()->profesional()->create();
        $profPestanas = Usuario::factory()->profesional()->create();

        $turno = Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profUnas->id,
            'servicio_id' => $servicioUnas->id,
            'combo_id' => $combo->id,
            'fecha' => '2026-10-06',
            'hora_inicio' => '08:00',
            'hora_fin' => '10:00',
            'precio_total' => 24000,
            'duracion_total' => 120,
        ]);
        $turno->adicionales()->create(['servicio_id' => $servicioUnas->id, 'profesional_id' => $profUnas->id, 'precio' => 10000]);
        $turno->adicionales()->create(['servicio_id' => $servicioPestanas->id, 'profesional_id' => $profPestanas->id, 'precio' => 20000]);

        // profPestanas no es turnos.profesional_id, pero igual tiene que verlo.
        $this->actingAs($profPestanas)
            ->get('/mi-agenda')
            ->assertInertia(fn (Assert $page) => $page
                ->has('turnosPorFecha.2026-10-06', 1)
                ->where('turnosPorFecha.2026-10-06.0.id', $turno->id)
                ->where('turnosPorFecha.2026-10-06.0.esCombo', true)
                ->where('turnosPorFecha.2026-10-06.0.servicio', 'Combo mixto'));
    }

    /**
     * RF-P01: el turno muestra adicionales, a domicilio y precio total.
     */
    public function test_el_turno_muestra_adicionales_domicilio_y_precio(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $servicio = Servicio::factory()->create();
        $adicional = Servicio::factory()->create(['nombre' => 'Nail art', 'es_adicional' => true, 'categoria' => $servicio->categoria]);
        $turno = Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profesional->id,
            'servicio_id' => $servicio->id,
            'fecha' => '2026-10-06',
            'hora_inicio' => '10:00',
            'hora_fin' => '11:00',
            'a_domicilio' => true,
            'direccion' => 'Calle Falsa 123',
            'precio_total' => 15000,
            'duracion_total' => 60,
        ]);
        $turno->adicionales()->create(['servicio_id' => $adicional->id, 'profesional_id' => $profesional->id, 'precio' => 2000]);

        $this->actingAs($profesional)
            ->get('/mi-agenda')
            ->assertInertia(fn (Assert $page) => $page
                ->where('turnosPorFecha.2026-10-06.0.adicionales', ['Nail art'])
                ->where('turnosPorFecha.2026-10-06.0.a_domicilio', true)
                ->where('turnosPorFecha.2026-10-06.0.direccion', 'Calle Falsa 123')
                ->where('turnosPorFecha.2026-10-06.0.precio_total', '15000.00'));
    }

    /**
     * RF-P04: una clienta no puede ver el panel propio de la profesional.
     */
    public function test_una_clienta_no_puede_ver_mi_agenda(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs($clienta)->get('/mi-agenda')->assertForbidden();
    }

    /**
     * RF-P04: la administradora tampoco (no atiende turnos ella misma).
     */
    public function test_una_administradora_no_puede_ver_mi_agenda(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->get('/mi-agenda')->assertForbidden();
    }

    /**
     * RF-P01: un invitado sin sesión es redirigido al login.
     */
    public function test_un_invitado_no_puede_ver_mi_agenda(): void
    {
        $this->get('/mi-agenda')->assertRedirect('/login');
    }

    private function turno(Usuario $profesional, Servicio $servicio, string $fecha, string $horaInicio, string $horaFin): Turno
    {
        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => 'martes',
            'categoria' => $servicio->categoria,
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profesional->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'duracion_total' => (strtotime($horaFin) - strtotime($horaInicio)) / 60,
        ]);
    }
}
