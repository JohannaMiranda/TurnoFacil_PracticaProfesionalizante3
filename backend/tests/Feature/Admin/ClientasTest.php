<?php

namespace Tests\Feature\Admin;

use App\Enums\EstadoTurno;
use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientasTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_las_clientas_registradas(): void
    {
        $clienta = Usuario::factory()->create(['nombre' => 'Ana', 'apellido' => 'Ruiz']);

        $this->actingAs($this->administradora())
            ->get('/admin/clientas')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Clientas/Index')
                ->where('clientas.0.id', $clienta->id)
                ->where('clientas.0.nombre', 'Ana')
                ->where('clientas.0.apellido', 'Ruiz'));
    }

    public function test_no_incluye_administradoras_en_el_listado(): void
    {
        $this->administradora();
        $clienta = Usuario::factory()->create();

        $this->actingAs($this->administradora())
            ->get('/admin/clientas')
            ->assertInertia(fn (Assert $page) => $page
                ->has('clientas', 1)
                ->where('clientas.0.id', $clienta->id));
    }

    public function test_muestra_el_historial_completo_de_una_clienta_del_mas_reciente_al_mas_antiguo(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['nombre' => 'Manicura clásica']);

        $turnoAntiguo = $this->turno($clienta, $servicio, '2026-09-01', EstadoTurno::Atendido);
        $turnoReciente = $this->turno($clienta, $servicio, '2026-10-12', EstadoTurno::Confirmado);

        $this->actingAs($this->administradora())
            ->get("/admin/clientas/{$clienta->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Clientas/Historial')
                ->where('clienta.id', $clienta->id)
                ->has('turnos', 2)
                ->where('turnos.0.id', $turnoReciente->id)
                ->where('turnos.1.id', $turnoAntiguo->id));
    }

    public function test_el_historial_incluye_turnos_cancelados(): void
    {
        $clienta = Usuario::factory()->create();
        $turno = $this->turno($clienta, Servicio::factory()->create(), '2026-10-12', EstadoTurno::Cancelado);

        $this->actingAs($this->administradora())
            ->get("/admin/clientas/{$clienta->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('turnos.0.id', $turno->id)
                ->where('turnos.0.estado', 'cancelado'));
    }

    public function test_devuelve_404_si_el_usuario_no_es_una_clienta(): void
    {
        $otraAdministradora = $this->administradora();

        $this->actingAs($this->administradora())
            ->get("/admin/clientas/{$otraAdministradora->id}")
            ->assertNotFound();
    }

    public function test_una_clienta_no_puede_ver_el_listado_de_clientas(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get('/admin/clientas')
            ->assertForbidden();
    }

    public function test_una_clienta_no_puede_ver_el_historial_de_otra_clienta(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs(Usuario::factory()->create())
            ->get("/admin/clientas/{$clienta->id}")
            ->assertForbidden();
    }

    public function test_un_invitado_no_puede_ver_el_listado_de_clientas(): void
    {
        $this->get('/admin/clientas')->assertRedirect('/login');
    }

    /**
     * RF-15/RF-C04: un turno de combo figura en el historial con el nombre del combo.
     */
    public function test_el_historial_muestra_los_turnos_de_combo_con_su_nombre(): void
    {
        $clienta = Usuario::factory()->create();
        $administradora = $this->administradora();
        $combo = Combo::create([
            'nombre' => 'Combo uñas', 'precio' => 27200, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $turno = $this->turno($clienta, Servicio::factory()->create(['nombre' => 'Semipermanente']), '2026-10-12', EstadoTurno::Pendiente);
        $turno->update(['combo_id' => $combo->id]);

        $this->actingAs($administradora)
            ->get("/admin/clientas/{$clienta->id}")
            ->assertInertia(fn (Assert $page) => $page->where('turnos.0.servicio', 'Combo uñas'));
    }

    private function administradora(): Usuario
    {
        return Usuario::factory()->administradora()->create();
    }

    private function turno(Usuario $clienta, Servicio $servicio, string $fecha, EstadoTurno $estado): Turno
    {
        return Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'estado' => $estado,
        ]);
    }
}
