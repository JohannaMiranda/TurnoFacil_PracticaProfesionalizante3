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

    /**
     * RF-17/RF-C04: un turno de combo guarda en servicio_id solo un servicio
     * de referencia; en el resumen se cuenta como el combo, no como ese
     * servicio. El combo y el servicio comparten id 1, y aun así no se mezclan.
     */
    public function test_los_combos_se_cuentan_como_combos_y_no_como_su_servicio_de_referencia(): void
    {
        $administradora = $this->administradora();
        $esmaltado = Servicio::factory()->create(['nombre' => 'Esmaltado semipermanente']);
        $combo = Combo::create([
            'nombre' => 'Combo uñas', 'precio' => 20000, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync([$esmaltado->id]);

        $this->turno($esmaltado, '2026-10-05', EstadoTurno::Atendido, 16000);
        $this->turno($esmaltado, '2026-10-06', EstadoTurno::Atendido, 20000)->update(['combo_id' => $combo->id]);
        $this->turno($esmaltado, '2026-10-07', EstadoTurno::Pendiente, 20000)->update(['combo_id' => $combo->id]);

        $this->actingAs($administradora)
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16')
            ->assertInertia(fn (Assert $page) => $page
                ->has('serviciosMasSolicitados', 2)
                ->where('serviciosMasSolicitados.0.servicio', 'Combo uñas')
                ->where('serviciosMasSolicitados.0.esCombo', true)
                ->where('serviciosMasSolicitados.0.cantidad', 2)
                ->where('serviciosMasSolicitados.1.servicio', 'Esmaltado semipermanente')
                ->where('serviciosMasSolicitados.1.esCombo', false)
                ->where('serviciosMasSolicitados.1.servicio_id', $esmaltado->id)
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

    /**
     * RF-A02: el resumen desglosa cantidad e ingreso estimado por profesional activa.
     */
    public function test_desglosa_cantidad_e_ingreso_por_profesional(): void
    {
        $profesionalA = Usuario::factory()->profesional()->create(['nombre' => 'Cynthia', 'apellido' => 'Miranda']);
        $profesionalB = Usuario::factory()->profesional()->create(['nombre' => 'Doris', 'apellido' => 'Miranda']);
        $servicio = Servicio::factory()->create();

        $this->turno($servicio, '2026-10-05', EstadoTurno::Atendido, 10000, $profesionalA);
        $this->turno($servicio, '2026-10-06', EstadoTurno::Pendiente, 10000, $profesionalA);
        $this->turno($servicio, '2026-10-07', EstadoTurno::Atendido, 5000, $profesionalB);

        $this->actingAs($this->administradora())
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16')
            ->assertInertia(fn (Assert $page) => $page
                ->where('resumenPorProfesional.0.profesional', 'Cynthia Miranda')
                ->where('resumenPorProfesional.0.cantidad', 2)
                ->where('resumenPorProfesional.0.ingresoEstimado', '10000.00')
                ->where('resumenPorProfesional.1.profesional', 'Doris Miranda')
                ->where('resumenPorProfesional.1.cantidad', 1)
                ->where('resumenPorProfesional.1.ingresoEstimado', '5000.00'));
    }

    /**
     * RF-A02/RF-C06: en un combo mixto, el desglose cuenta el turno para las
     * dos profesionales, no solo para la que quedó como `profesional_id`.
     */
    public function test_el_desglose_por_profesional_incluye_combos_mixtos_para_las_dos(): void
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
            'fecha' => '2026-10-05',
            'hora_inicio' => '08:00',
            'hora_fin' => '10:00',
            'duracion_total' => 120,
            'precio_total' => 24000,
            'estado' => EstadoTurno::Atendido,
        ]);
        $turno->adicionales()->create(['servicio_id' => $servicioUnas->id, 'profesional_id' => $profUnas->id, 'precio' => 10000]);
        $turno->adicionales()->create(['servicio_id' => $servicioPestanas->id, 'profesional_id' => $profPestanas->id, 'precio' => 14000]);

        $respuesta = $this->actingAs($administradora)
            ->get('/admin/resumen?desde=2026-10-01&hasta=2026-10-16');

        $respuesta->assertInertia(fn (Assert $page) => $page
            ->where('resumenPorProfesional.0.cantidad', 1)
            ->where('resumenPorProfesional.0.ingresoEstimado', '24000.00')
            ->where('resumenPorProfesional.1.cantidad', 1)
            ->where('resumenPorProfesional.1.ingresoEstimado', '24000.00'));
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

    private function turno(Servicio $servicio, string $fecha, EstadoTurno $estado, float $precio, ?Usuario $profesional = null): Turno
    {
        return Turno::factory()->create([
            'clienta_id' => Usuario::factory(),
            'profesional_id' => $profesional?->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'estado' => $estado,
            'precio_servicio' => $precio,
            // El resumen suma precio_total (no precio_servicio): es el que
            // incluye adicionales, a domicilio o el precio fijo de un combo.
            'precio_total' => $precio,
        ]);
    }
}
