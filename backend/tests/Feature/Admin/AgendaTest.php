<?php

namespace Tests\Feature\Admin;

use App\Enums\EstadoTurno;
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
    ): Turno {
        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'servicio_id' => Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]),
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'estado' => $estado,
        ]);
    }
}
