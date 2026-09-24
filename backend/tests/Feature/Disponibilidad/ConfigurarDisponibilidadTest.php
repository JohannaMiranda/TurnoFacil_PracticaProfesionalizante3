<?php

namespace Tests\Feature\Disponibilidad;

use App\Models\Disponibilidad;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConfigurarDisponibilidadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-08: la administradora agrega una franja horaria válida.
     */
    public function test_una_administradora_agrega_una_franja_horaria_valida(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        $response->assertRedirect(route('disponibilidad.index'));
        $this->assertDatabaseHas('disponibilidades', [
            'administradora_id' => $administradora->id,
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);
    }

    /**
     * RF-08: la hora de inicio debe ser menor a la hora de fin.
     */
    public function test_no_agrega_una_franja_con_hora_de_inicio_posterior_o_igual_a_la_de_fin(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '18:00',
            'hora_fin' => '09:00',
        ]);

        $response->assertSessionHasErrors('hora_fin');
        $this->assertSame(0, Disponibilidad::count());

        $response = $this->actingAs($administradora)->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '09:00',
        ]);

        $response->assertSessionHasErrors('hora_fin');
        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-08: no se permiten franjas superpuestas para el mismo día.
     */
    public function test_no_agrega_una_franja_superpuesta_con_otra_del_mismo_dia(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        Disponibilidad::factory()->create([
            'administradora_id' => $administradora->id,
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '13:00',
        ]);

        $response = $this->actingAs($administradora)->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '12:00',
            'hora_fin' => '15:00',
        ]);

        $response->assertSessionHasErrors('hora_inicio');
        $this->assertSame(1, Disponibilidad::count());
    }

    /**
     * RF-08: sí se permiten franjas del mismo día que no se superponen.
     */
    public function test_agrega_una_franja_que_no_se_superpone_con_otra_del_mismo_dia(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        Disponibilidad::factory()->create([
            'administradora_id' => $administradora->id,
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
        ]);

        $response = $this->actingAs($administradora)->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '14:00',
            'hora_fin' => '18:00',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Disponibilidad::count());
    }

    /**
     * RF-08: el mismo horario se puede repetir en días distintos.
     */
    public function test_agrega_el_mismo_horario_en_un_dia_distinto(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        Disponibilidad::factory()->create([
            'administradora_id' => $administradora->id,
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        $response = $this->actingAs($administradora)->post('/disponibilidad', [
            'dia_semana' => 'martes',
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Disponibilidad::count());
    }

    /**
     * RF-08: una clienta no puede configurar disponibilidad.
     */
    public function test_una_clienta_no_puede_configurar_disponibilidad(): void
    {
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        $response->assertForbidden();
        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-08: una clienta no puede ver el listado de disponibilidad.
     */
    public function test_una_clienta_no_puede_ver_el_listado_de_disponibilidad(): void
    {
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->get('/disponibilidad');

        $response->assertForbidden();
    }

    /**
     * RF-08: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $response = $this->post('/disponibilidad', [
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        $response->assertRedirect(route('login'));
    }

    /**
     * RF-08: el listado solo muestra las franjas de la administradora autenticada.
     */
    public function test_el_listado_solo_muestra_las_franjas_propias(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $otraAdministradora = Usuario::factory()->administradora()->create();
        Disponibilidad::factory()->create(['administradora_id' => $administradora->id, 'dia_semana' => 'lunes']);
        Disponibilidad::factory()->create(['administradora_id' => $otraAdministradora->id, 'dia_semana' => 'martes']);

        $response = $this->actingAs($administradora)->get('/disponibilidad');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Disponibilidad/Index')
            ->has('franjas', 1)
            ->where('franjas.0.dia_semana', 'lunes')
        );
    }

    /**
     * RF-08: la administradora elimina una franja propia.
     */
    public function test_una_administradora_elimina_una_franja_propia(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $franja = Disponibilidad::factory()->create(['administradora_id' => $administradora->id]);

        $response = $this->actingAs($administradora)->delete("/disponibilidad/{$franja->id}");

        $response->assertRedirect(route('disponibilidad.index'));
        $this->assertDatabaseMissing('disponibilidades', ['id' => $franja->id]);
    }

    /**
     * RF-08: una administradora no puede eliminar la franja de otra administradora.
     */
    public function test_una_administradora_no_puede_eliminar_la_franja_de_otra(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $otraAdministradora = Usuario::factory()->administradora()->create();
        $franja = Disponibilidad::factory()->create(['administradora_id' => $otraAdministradora->id]);

        $response = $this->actingAs($administradora)->delete("/disponibilidad/{$franja->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('disponibilidades', ['id' => $franja->id]);
    }
}
