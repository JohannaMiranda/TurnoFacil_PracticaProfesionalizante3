<?php

namespace Tests\Feature\Chat;

use App\Models\MensajeDirecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Chats individuales entre una clienta y una profesional. La administradora
 * no participa (tiene el chat interno con las profesionales).
 */
class ConversacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_clienta_ve_las_profesionales_activas_para_elegir(): void
    {
        $clienta = Usuario::factory()->create();
        Usuario::factory()->profesional()->create(['nombre' => 'Cynthia']);
        Usuario::factory()->profesional()->create(['nombre' => 'Doris']);
        Usuario::factory()->profesional()->create(['nombre' => 'Inactiva', 'activo' => false]);
        Usuario::factory()->administradora()->create(['nombre' => 'Admin']);

        $this->actingAs($clienta)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mensajes/Index')
                ->has('conversaciones', 2)
                ->where('conversaciones.0.nombre', 'Cynthia')
                ->where('conversaciones.1.nombre', 'Doris'));
    }

    public function test_la_clienta_no_ve_a_la_administradora_en_su_lista(): void
    {
        $clienta = Usuario::factory()->create();
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($clienta)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page->where('conversaciones', []));

        $this->actingAs($clienta)->get("/mensajes/{$administradora->id}")->assertNotFound();
        $this->actingAs($clienta)->post("/mensajes/{$administradora->id}", ['texto' => 'Hola'])->assertNotFound();
    }

    public function test_la_clienta_le_escribe_a_la_profesional_que_elige(): void
    {
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();

        $this->actingAs($clienta)->post("/mensajes/{$profesional->id}", ['texto' => 'Hola, ¿tenés turno el viernes?'])
            ->assertRedirect(route('mensajes.show', $profesional));

        $this->assertDatabaseHas('mensajes_directos', [
            'clienta_id' => $clienta->id,
            'profesional_id' => $profesional->id,
            'autor_id' => $clienta->id,
            'texto' => 'Hola, ¿tenés turno el viernes?',
            'leido_en' => null,
        ]);
    }

    public function test_la_clienta_no_le_escribe_a_otra_clienta(): void
    {
        $clienta = Usuario::factory()->create();
        $otraClienta = Usuario::factory()->create();

        $this->actingAs($clienta)->post("/mensajes/{$otraClienta->id}", ['texto' => 'Hola'])->assertNotFound();

        $this->assertDatabaseCount('mensajes_directos', 0);
    }

    public function test_la_clienta_no_le_escribe_a_una_profesional_dada_de_baja(): void
    {
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create(['activo' => false]);

        $this->actingAs($clienta)->post("/mensajes/{$profesional->id}", ['texto' => 'Hola'])->assertForbidden();

        $this->assertDatabaseCount('mensajes_directos', 0);
    }

    public function test_la_profesional_ve_solo_las_clientas_que_le_escribieron(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $quienEscribio = Usuario::factory()->create(['nombre' => 'Maria']);
        Usuario::factory()->create(['nombre' => 'Silenciosa']);
        MensajeDirecto::factory()->create([
            'clienta_id' => $quienEscribio->id,
            'profesional_id' => $profesional->id,
            'texto' => 'Hola!',
        ]);

        $this->actingAs($profesional)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page
                ->has('conversaciones', 1)
                ->where('conversaciones.0.id', $quienEscribio->id)
                ->where('conversaciones.0.no_leidos', 1)
                ->where('conversaciones.0.ultimo_mensaje.texto', 'Hola!')
                ->where('conversaciones.0.ultimo_mensaje.propio', false));
    }

    public function test_la_lista_ordena_la_conversacion_mas_reciente_primero(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $antigua = Usuario::factory()->create(['nombre' => 'Ana']);
        $reciente = Usuario::factory()->create(['nombre' => 'Zoe']);
        MensajeDirecto::factory()->create(['clienta_id' => $antigua->id, 'profesional_id' => $profesional->id]);
        MensajeDirecto::factory()->create(['clienta_id' => $reciente->id, 'profesional_id' => $profesional->id]);

        $this->actingAs($profesional)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page
                ->where('conversaciones.0.id', $reciente->id)
                ->where('conversaciones.1.id', $antigua->id));
    }

    public function test_la_profesional_responde_a_una_clienta_que_le_escribio(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $clienta = Usuario::factory()->create();
        MensajeDirecto::factory()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);

        $this->actingAs($profesional)->post("/mensajes/{$clienta->id}", ['texto' => 'Sí, el viernes a las 10.'])
            ->assertRedirect(route('mensajes.show', $clienta));

        $this->assertDatabaseHas('mensajes_directos', [
            'clienta_id' => $clienta->id,
            'profesional_id' => $profesional->id,
            'autor_id' => $profesional->id,
            'texto' => 'Sí, el viernes a las 10.',
        ]);
    }

    public function test_la_profesional_no_inicia_una_conversacion_con_una_clienta_que_no_le_escribio(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $clienta = Usuario::factory()->create();

        $this->actingAs($profesional)->get("/mensajes/{$clienta->id}")->assertNotFound();
        $this->actingAs($profesional)->post("/mensajes/{$clienta->id}", ['texto' => 'Hola'])->assertNotFound();

        $this->assertDatabaseCount('mensajes_directos', 0);
    }

    public function test_una_profesional_no_ve_la_conversacion_de_otra_profesional(): void
    {
        $profesionalA = Usuario::factory()->profesional()->create();
        $profesionalB = Usuario::factory()->profesional()->create();
        $clienta = Usuario::factory()->create();
        MensajeDirecto::factory()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesionalA->id, 'texto' => 'Privado']);

        $this->actingAs($profesionalB)->get("/mensajes/{$clienta->id}")->assertNotFound();
        $this->actingAs($profesionalB)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page->where('conversaciones', []));
    }

    public function test_una_profesional_no_conversa_con_otra_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $otra = Usuario::factory()->profesional()->create();

        $this->actingAs($profesional)->get("/mensajes/{$otra->id}")->assertNotFound();
        $this->actingAs($profesional)->post("/mensajes/{$otra->id}", ['texto' => 'Hola'])->assertNotFound();
    }

    public function test_la_conversacion_muestra_los_mensajes_en_orden_y_de_quien_son(): void
    {
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();
        MensajeDirecto::factory()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id, 'texto' => 'Primero']);
        MensajeDirecto::factory()->deLaProfesional()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id, 'texto' => 'Segundo']);

        $this->actingAs($clienta)->get("/mensajes/{$profesional->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mensajes/Conversacion')
                ->where('interlocutora.id', $profesional->id)
                ->where('puedeEscribir', true)
                ->has('mensajes', 2)
                ->where('mensajes.0.texto', 'Primero')
                ->where('mensajes.0.propio', true)
                ->where('mensajes.1.texto', 'Segundo')
                ->where('mensajes.1.propio', false));
    }

    public function test_abrir_la_conversacion_marca_como_leidos_los_mensajes_recibidos(): void
    {
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();
        $recibido = MensajeDirecto::factory()->deLaProfesional()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);
        $propio = MensajeDirecto::factory()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);

        $this->actingAs($clienta)->get("/mensajes/{$profesional->id}")->assertOk();

        $this->assertNotNull($recibido->refresh()->leido_en);
        $this->assertNull($propio->refresh()->leido_en);
    }

    public function test_el_mensaje_propio_figura_como_visto_cuando_la_otra_persona_lo_lee(): void
    {
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();
        MensajeDirecto::factory()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);

        $this->actingAs($clienta)->get("/mensajes/{$profesional->id}")
            ->assertInertia(fn (Assert $page) => $page->where('mensajes.0.visto', false));

        $this->actingAs($profesional)->get("/mensajes/{$clienta->id}")->assertOk();

        $this->actingAs($clienta)->get("/mensajes/{$profesional->id}")
            ->assertInertia(fn (Assert $page) => $page->where('mensajes.0.visto', true));
    }

    public function test_el_contador_del_menu_cuenta_los_mensajes_sin_leer_de_cada_persona(): void
    {
        $clienta = Usuario::factory()->create();
        $otraClienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();
        MensajeDirecto::factory()->count(2)->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);
        MensajeDirecto::factory()->deLaProfesional()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);
        MensajeDirecto::factory()->create(['clienta_id' => $otraClienta->id, 'profesional_id' => $profesional->id]);
        MensajeDirecto::factory()->deLaProfesional()->leido()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);

        $this->actingAs($profesional)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page->where('mensajes.noLeidos', 3));

        $this->actingAs($clienta)->get('/mensajes')
            ->assertInertia(fn (Assert $page) => $page->where('mensajes.noLeidos', 1));
    }

    public function test_el_mensaje_no_puede_estar_vacio_ni_ser_demasiado_largo(): void
    {
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();

        $this->actingAs($clienta)->post("/mensajes/{$profesional->id}", ['texto' => ''])->assertSessionHasErrors('texto');
        $this->actingAs($clienta)->post("/mensajes/{$profesional->id}", ['texto' => str_repeat('a', 2001)])->assertSessionHasErrors('texto');

        $this->assertDatabaseCount('mensajes_directos', 0);
    }

    public function test_la_administradora_no_accede_a_los_chats_individuales(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $clienta = Usuario::factory()->create();
        $profesional = Usuario::factory()->profesional()->create();
        MensajeDirecto::factory()->create(['clienta_id' => $clienta->id, 'profesional_id' => $profesional->id]);

        $this->actingAs($administradora)->get('/mensajes')->assertForbidden();
        $this->actingAs($administradora)->get("/mensajes/{$clienta->id}")->assertForbidden();
        $this->actingAs($administradora)->post("/mensajes/{$profesional->id}", ['texto' => 'Hola'])->assertForbidden();
    }

    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $this->get('/mensajes')->assertRedirect(route('login'));
    }

    public function test_el_chat_interno_sigue_cerrado_a_las_clientas(): void
    {
        $this->actingAs(Usuario::factory()->create())->get('/chat')->assertForbidden();
    }
}
