<?php

namespace Tests\Feature\Admin;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 12/10/2026: semana actual = 12/10 (lunes) a 18/10/2026 (domingo).
        Carbon::setTestNow(Carbon::parse('2026-10-12 09:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_agrupa_los_turnos_de_la_semana_actual_por_fecha(): void
    {
        $turnoLunes = $this->turno(fecha: '2026-10-12', horaInicio: '09:00', horaFin: '10:00');
        $turnoMiercoles = $this->turno(fecha: '2026-10-14', horaInicio: '11:00', horaFin: '12:00');
        $this->turno(fecha: '2026-10-19', horaInicio: '09:00', horaFin: '10:00'); // fuera de la semana

        $this->actingAs($this->administradora())
            ->get('/admin/agenda')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Agenda/Index')
                ->where('desde', '2026-10-12')
                ->where('hasta', '2026-10-18')
                ->where('turnosPorFecha.2026-10-12.0.id', $turnoLunes->id)
                ->where('turnosPorFecha.2026-10-14.0.id', $turnoMiercoles->id)
                ->missing('turnosPorFecha.2026-10-19'));
    }

    public function test_muestra_los_turnos_cancelados_sin_ocultarlos(): void
    {
        $turno = $this->turno(fecha: '2026-10-12', estado: EstadoTurno::Cancelado);

        $this->actingAs($this->administradora())
            ->get('/admin/agenda')
            ->assertInertia(fn (Assert $page) => $page
                ->where('turnosPorFecha.2026-10-12.0.id', $turno->id)
                ->where('turnosPorFecha.2026-10-12.0.estado', 'cancelado')
                ->where('turnosPorFecha.2026-10-12.0.puedeCancelar', false)
                ->where('turnosPorFecha.2026-10-12.0.puedeConfirmar', false));
    }

    public function test_las_acciones_disponibles_dependen_del_estado(): void
    {
        $turno = $this->turno(fecha: '2026-10-12', estado: EstadoTurno::Pendiente);

        $this->actingAs($this->administradora())
            ->get('/admin/agenda')
            ->assertInertia(fn (Assert $page) => $page
                ->where('turnosPorFecha.2026-10-12.0.puedeConfirmar', true)
                ->where('turnosPorFecha.2026-10-12.0.puedeAtender', false)
                ->where('turnosPorFecha.2026-10-12.0.puedeCancelar', true)
                ->where('turnosPorFecha.2026-10-12.0.puedeReprogramar', true));
    }

    public function test_permite_filtrar_por_un_rango_de_fechas_explicito(): void
    {
        $turno = $this->turno(fecha: '2026-11-02', horaInicio: '09:00', horaFin: '10:00');

        $this->actingAs($this->administradora())
            ->get('/admin/agenda?desde=2026-11-02&hasta=2026-11-02')
            ->assertInertia(fn (Assert $page) => $page
                ->where('desde', '2026-11-02')
                ->where('hasta', '2026-11-02')
                ->where('turnosPorFecha.2026-11-02.0.id', $turno->id));
    }

    /**
     * RF-A01/RF-A03: filtrada por profesional, solo muestra los turnos de esa profesional.
     */
    public function test_filtra_la_agenda_por_profesional(): void
    {
        $profesionalA = Usuario::factory()->profesional()->create();
        $profesionalB = Usuario::factory()->profesional()->create();
        $turnoA = $this->turno(fecha: '2026-10-12', profesional: $profesionalA);
        $this->turno(fecha: '2026-10-12', profesional: $profesionalB);

        $this->actingAs($this->administradora())
            ->get("/admin/agenda?profesional_id={$profesionalA->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('profesionalId', $profesionalA->id)
                ->has('turnosPorFecha.2026-10-12', 1)
                ->where('turnosPorFecha.2026-10-12.0.id', $turnoA->id));
    }

    /**
     * RF-A01/RF-C06: filtrada por una de las dos profesionales de un combo
     * mixto, el turno aparece aunque `turnos.profesional_id` sea la otra.
     */
    public function test_filtra_por_la_otra_profesional_de_un_combo_mixto(): void
    {
        $administradora = $this->administradora();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);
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
            'fecha' => '2026-10-12',
            'hora_inicio' => '08:00',
            'hora_fin' => '10:00',
            'duracion_total' => 120,
        ]);
        $turno->adicionales()->create(['servicio_id' => $servicioUnas->id, 'profesional_id' => $profUnas->id, 'precio' => 10000]);
        $turno->adicionales()->create(['servicio_id' => $servicioPestanas->id, 'profesional_id' => $profPestanas->id, 'precio' => 20000]);

        $this->actingAs($administradora)
            ->get("/admin/agenda?profesional_id={$profPestanas->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('turnosPorFecha.2026-10-12', 1)
                ->where('turnosPorFecha.2026-10-12.0.id', $turno->id)
                // RF-C04: se muestra con el nombre del combo, no el del servicio de referencia.
                ->where('turnosPorFecha.2026-10-12.0.servicio', 'Combo mixto'));
    }

    public function test_una_clienta_no_puede_ver_la_agenda(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get('/admin/agenda')
            ->assertForbidden();
    }

    public function test_un_invitado_no_puede_ver_la_agenda(): void
    {
        $this->get('/admin/agenda')->assertRedirect('/login');
    }

    private function administradora(): Usuario
    {
        return Usuario::factory()->administradora()->create();
    }

    private function turno(
        string $fecha = '2026-10-12',
        string $horaInicio = '10:00',
        string $horaFin = '11:00',
        EstadoTurno $estado = EstadoTurno::Pendiente,
        ?Usuario $profesional = null,
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profesional?->id,
            'servicio_id' => Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]),
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'estado' => $estado,
        ]);
    }
}
