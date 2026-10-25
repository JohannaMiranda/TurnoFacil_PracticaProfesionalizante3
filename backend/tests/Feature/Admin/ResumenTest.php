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

class ResumenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-16 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_usa_el_mes_actual_por_defecto_cuando_no_se_indica_rango(): void
    {
        $this->actingAs($this->administradora())
            ->get('/admin/resumen')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Resumen/Index')
                ->where('desde', '2026-10-01')
                ->where('hasta', '2026-10-16'));
    }

    public function test_cuenta_los_turnos_por_estado_en_el_rango(): void
    {
        $servicio = Servicio::factory()->create();
        $this->turno($servicio, '2026-10-05', EstadoTurno::Pendiente, 10);
        $this->turno($servicio, '2026-10-06', EstadoTurno::Confirmado, 10);
        $this->turno($servicio, '2026-10-07', EstadoTurno::Atendido, 10);
        $this->turno($servicio, '2026-10-08', EstadoTurno::Atendido, 10);
        $this->turno($servicio, '2026-10-09', EstadoTurno::Cancelado, 10);
        $this->turno($servicio, '2026-09-30', EstadoTurno::Atendido, 10); // fuera de rango

        $this->actingAs($this->administradora())
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16')
            ->assertInertia(fn (Assert $page) => $page
                ->where('turnosPorEstado.pendiente', 1)
                ->where('turnosPorEstado.confirmado', 1)
                ->where('turnosPorEstado.atendido', 2)
                ->where('turnosPorEstado.cancelado', 1));
    }

    public function test_ordena_los_servicios_mas_solicitados_de_forma_descendente(): void
    {
        $esmaltado = Servicio::factory()->create(['nombre' => 'Esmaltado semipermanente']);
        $manicura = Servicio::factory()->create(['nombre' => 'Manicura clásica']);

        $this->turno($esmaltado, '2026-10-05', EstadoTurno::Atendido, 10);
        $this->turno($esmaltado, '2026-10-06', EstadoTurno::Pendiente, 10);
        $this->turno($manicura, '2026-10-07', EstadoTurno::Confirmado, 10);

        $this->actingAs($this->administradora())
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16')
            ->assertInertia(fn (Assert $page) => $page
                ->where('serviciosMasSolicitados.0.servicio', 'Esmaltado semipermanente')
                ->where('serviciosMasSolicitados.0.cantidad', 2)
                ->where('serviciosMasSolicitados.1.servicio', 'Manicura clásica')
                ->where('serviciosMasSolicitados.1.cantidad', 1));
    }

    /**
     * RF-04 permite reutilizar el nombre de un servicio desactivado: dos
     * servicios distintos con el mismo nombre no deben mezclarse en una sola
     * línea del resumen.
     */
    public function test_no_mezcla_servicios_distintos_que_comparten_nombre(): void
    {
        $desactivado = Servicio::factory()->inactivo()->create(['nombre' => 'Manicura clásica']);
        $nuevo = Servicio::factory()->create(['nombre' => 'Manicura clásica']);

        $this->turno($desactivado, '2026-10-05', EstadoTurno::Atendido, 10);
        $this->turno($nuevo, '2026-10-06', EstadoTurno::Atendido, 10);
        $this->turno($nuevo, '2026-10-07', EstadoTurno::Atendido, 10);

        $this->actingAs($this->administradora())
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16')
            ->assertInertia(fn (Assert $page) => $page
                ->has('serviciosMasSolicitados', 2)
                ->where('serviciosMasSolicitados.0.servicio_id', $nuevo->id)
                ->where('serviciosMasSolicitados.0.servicio', 'Manicura clásica')
                ->where('serviciosMasSolicitados.0.cantidad', 2)
                ->where('serviciosMasSolicitados.1.servicio_id', $desactivado->id)
                ->where('serviciosMasSolicitados.1.servicio', 'Manicura clásica')
                ->where('serviciosMasSolicitados.1.cantidad', 1));
    }

    public function test_el_ingreso_estimado_solo_suma_turnos_atendidos(): void
    {
        $servicio = Servicio::factory()->create();
        $this->turno($servicio, '2026-10-05', EstadoTurno::Atendido, 8000);
        $this->turno($servicio, '2026-10-06', EstadoTurno::Atendido, 5000);
        $this->turno($servicio, '2026-10-07', EstadoTurno::Confirmado, 9000);
        $this->turno($servicio, '2026-10-08', EstadoTurno::Cancelado, 7000);

        $this->actingAs($this->administradora())
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16')
            ->assertInertia(fn (Assert $page) => $page->where('ingresoEstimado', '13000.00'));
    }

    public function test_una_clienta_no_puede_ver_el_resumen(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get('/admin/resumen')
            ->assertForbidden();
    }

    public function test_un_invitado_no_puede_ver_el_resumen(): void
    {
        $this->get('/admin/resumen')->assertRedirect('/login');
    }

    private function administradora(): Usuario
    {
        return Usuario::factory()->administradora()->create();
    }

    private function turno(Servicio $servicio, string $fecha, EstadoTurno $estado, float $precio): Turno
    {
        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'estado' => $estado,
            'precio_servicio' => $precio,
        ]);
    }
}
