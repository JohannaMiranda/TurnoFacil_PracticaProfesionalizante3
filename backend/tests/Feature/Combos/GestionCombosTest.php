<?php

namespace Tests\Feature\Combos;

use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GestionCombosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-C01/RF-C02: la administradora da de alta un combo; el precio es la
     * suma de sus servicios menos 20 % y la duración queda fija en 120 min.
     */
    public function test_una_administradora_da_de_alta_un_combo(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $servicioA = Servicio::factory()->create(['precio' => 10000]);
        $servicioB = Servicio::factory()->create(['precio' => 15000]);

        $response = $this->actingAs($administradora)->post('/combos', [
            'nombre' => 'Combo uñas + pestañas',
            'servicios' => [$servicioA->id, $servicioB->id],
        ]);

        $response->assertRedirect(route('combos.index'));
        $response->assertSessionHas('exito');

        $combo = Combo::firstOrFail();
        $this->assertSame('Combo uñas + pestañas', $combo->nombre);
        $this->assertSame('20000.00', $combo->precio);
        $this->assertSame(120, $combo->duracion_minutos);
        $this->assertTrue($combo->activo);
        $this->assertSame($administradora->id, $combo->creado_por);
        $this->assertSame([$servicioA->id, $servicioB->id], $combo->servicios->pluck('id')->sort()->values()->all());
    }

    /**
     * RF-C01: una profesional también puede dar de alta un combo.
     */
    public function test_una_profesional_da_de_alta_un_combo(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $servicioA = Servicio::factory()->create(['precio' => 10000]);
        $servicioB = Servicio::factory()->create(['precio' => 10000]);

        $response = $this->actingAs($profesional)->post('/combos', [
            'nombre' => 'Combo de la profesional',
            'servicios' => [$servicioA->id, $servicioB->id],
        ]);

        $response->assertRedirect(route('combos.index'));
        $this->assertSame($profesional->id, Combo::firstOrFail()->creado_por);
    }

    /**
     * RF-C01: hacen falta al menos dos servicios para armar un combo.
     */
    public function test_no_da_de_alta_un_combo_con_un_solo_servicio(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $servicio = Servicio::factory()->create();

        $response = $this->actingAs($administradora)->post('/combos', [
            'nombre' => 'Combo inválido',
            'servicios' => [$servicio->id],
        ]);

        $response->assertSessionHasErrors('servicios');
        $this->assertSame(0, Combo::count());
    }

    /**
     * RF-C01: una clienta no puede gestionar combos.
     */
    public function test_una_clienta_no_puede_dar_de_alta_un_combo(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioA = Servicio::factory()->create();
        $servicioB = Servicio::factory()->create();

        $response = $this->actingAs($clienta)->post('/combos', [
            'nombre' => 'Combo',
            'servicios' => [$servicioA->id, $servicioB->id],
        ]);

        $response->assertForbidden();
    }

    /**
     * RF-C01: una invitada no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $response = $this->get('/combos');

        $response->assertRedirect(route('login'));
    }

    /**
     * RF-C01: la administradora edita el nombre y los servicios de un combo;
     * el precio se recalcula.
     */
    public function test_una_administradora_edita_un_combo(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $servicioA = Servicio::factory()->create(['precio' => 10000]);
        $servicioB = Servicio::factory()->create(['precio' => 10000]);
        $servicioC = Servicio::factory()->create(['precio' => 20000]);
        $combo = Combo::create([
            'nombre' => 'Combo viejo', 'precio' => 16000, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync([$servicioA->id, $servicioB->id]);

        $response = $this->actingAs($administradora)->put("/combos/{$combo->id}", [
            'nombre' => 'Combo nuevo',
            'servicios' => [$servicioA->id, $servicioC->id],
        ]);

        $response->assertRedirect(route('combos.edit', $combo));

        $combo->refresh()->load('servicios');
        $this->assertSame('Combo nuevo', $combo->nombre);
        $this->assertSame('24000.00', $combo->precio);
        $this->assertSame([$servicioA->id, $servicioC->id], $combo->servicios->pluck('id')->sort()->values()->all());
    }

    /**
     * RF-C05: dar de baja un combo no afecta los turnos ya reservados con él.
     */
    public function test_dar_de_baja_un_combo_no_aparece_mas_pero_conserva_su_historial(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $servicioA = Servicio::factory()->create();
        $servicioB = Servicio::factory()->create();
        $combo = Combo::create([
            'nombre' => 'Combo', 'precio' => 10000, 'duracion_minutos' => 120,
            'activo' => true, 'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync([$servicioA->id, $servicioB->id]);

        $response = $this->actingAs($administradora)->delete("/combos/{$combo->id}");

        $response->assertRedirect(route('combos.index'));
        $response->assertSessionHas('exito');
        $this->assertFalse($combo->refresh()->activo);
        $this->assertDatabaseHas('combos', ['id' => $combo->id]);
    }

    /**
     * Devolución de la demo: un combo dado de baja se puede volver a habilitar.
     */
    public function test_una_administradora_habilita_un_combo_dado_de_baja(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $combo = $this->comboDeBaja($administradora);

        $response = $this->actingAs($administradora)->put("/combos/{$combo->id}/habilitar");

        $response->assertRedirect(route('combos.index'));
        $response->assertSessionHas('exito');
        $this->assertTrue($combo->refresh()->activo);
    }

    public function test_una_profesional_habilita_un_combo_dado_de_baja(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $combo = $this->comboDeBaja($profesional);

        $this->actingAs($profesional)->put("/combos/{$combo->id}/habilitar")->assertRedirect(route('combos.index'));

        $this->assertTrue($combo->refresh()->activo);
    }

    public function test_no_habilita_un_combo_con_servicios_dados_de_baja(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $combo = $this->comboDeBaja($administradora);
        $combo->servicios->first()->update(['activo' => false]);

        $response = $this->actingAs($administradora)->put("/combos/{$combo->id}/habilitar");

        $response->assertRedirect(route('combos.index'));
        $response->assertSessionHasErrors('habilitar');
        $this->assertFalse($combo->refresh()->activo);
    }

    public function test_una_clienta_no_puede_habilitar_un_combo(): void
    {
        $clienta = Usuario::factory()->create();
        $combo = $this->comboDeBaja(Usuario::factory()->administradora()->create());

        $this->actingAs($clienta)->put("/combos/{$combo->id}/habilitar")->assertForbidden();

        $this->assertFalse($combo->refresh()->activo);
    }

    private function comboDeBaja(Usuario $creador): Combo
    {
        $combo = Combo::create([
            'nombre' => 'Combo de baja', 'precio' => 10000, 'duracion_minutos' => 120,
            'activo' => false, 'creado_por' => $creador->id,
        ]);
        $combo->servicios()->sync([Servicio::factory()->create()->id, Servicio::factory()->create()->id]);

        return $combo->load('servicios');
    }
}
