<?php

namespace Tests\Feature\Chat;

use App\Models\Mensaje;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Chat interno entre administradora y profesionales (RF-CH01, RF-CH02): un
 * único grupo, visible solo para esos dos roles, con indicador de mensajes
 * no leídos.
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-CH01: la administradora ve el historial completo, del más antiguo
     * al más reciente, con autor y fecha/hora de cada mensaje.
     */
    public function test_la_administradora_ve_el_historial_de_mensajes(): void
    {
        $administradora = Usuario::factory()->administradora()->create(['nombre' => 'Johanna']);
        $profesional = Usuario::factory()->profesional()->create(['nombre' => 'Cynthia']);
        $primero = Mensaje::factory()->create(['usuario_id' => $administradora->id, 'texto' => 'Hola equipo']);
        $segundo = Mensaje::factory()->create(['usuario_id' => $profesional->id, 'texto' => 'Hola!']);

        $this->actingAs($administradora)
            ->get('/chat')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chat/Index')
                ->has('mensajes', 2)
                ->where('mensajes.0.id', $primero->id)
                ->where('mensajes.0.autor.nombre', 'Johanna')
                ->where('mensajes.0.texto', 'Hola equipo')
                ->where('mensajes.1.id', $segundo->id)
                ->where('mensajes.1.autor.nombre', 'Cynthia'));
    }

    /**
     * RF-CH01: una profesional también ve el mismo historial (un único
     * grupo, no conversaciones privadas).
     */
    public function test_una_profesional_ve_el_historial_de_mensajes(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $profesional = Usuario::factory()->profesional()->create();
        Mensaje::factory()->create(['usuario_id' => $administradora->id]);

        $this->actingAs($profesional)
            ->get('/chat')
            ->assertInertia(fn (Assert $page) => $page->component('Chat/Index')->has('mensajes', 1));
    }

    /**
     * RF-CH01: la administradora envía un mensaje nuevo.
     */
    public function test_la_administradora_envia_un_mensaje(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)
            ->post('/chat', ['texto' => 'Che, ¿cargamos el combo de lifting + laminado?'])
            ->assertRedirect(route('chat.index'));

        $this->assertDatabaseHas('mensajes', [
            'usuario_id' => $administradora->id,
            'texto' => 'Che, ¿cargamos el combo de lifting + laminado?',
        ]);
    }

    /**
     * RF-CH01: una profesional también puede escribir en el chat.
     */
    public function test_una_profesional_envia_un_mensaje(): void
    {
        $profesional = Usuario::factory()->profesional()->create();

        $this->actingAs($profesional)
            ->post('/chat', ['texto' => 'Sí, dale'])
            ->assertRedirect(route('chat.index'));

        $this->assertDatabaseHas('mensajes', ['usuario_id' => $profesional->id, 'texto' => 'Sí, dale']);
    }

    /**
     * RF-CH01: un mensaje vacío se rechaza.
     */
    public function test_no_envia_un_mensaje_vacio(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)
            ->post('/chat', ['texto' => ''])
            ->assertSessionHasErrors('texto');

        $this->assertSame(0, Mensaje::count());
    }

    /**
     * RF-CH01: una clienta no puede ver el chat interno.
     */
    public function test_una_clienta_no_puede_ver_el_chat(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs($clienta)->get('/chat')->assertForbidden();
    }

    /**
     * RF-CH01: una clienta no puede enviar un mensaje.
     */
    public function test_una_clienta_no_puede_enviar_un_mensaje(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs($clienta)->post('/chat', ['texto' => 'hola'])->assertForbidden();

        $this->assertSame(0, Mensaje::count());
    }

    /**
     * RF-CH01: una invitada sin sesión es redirigida al login.
     */
    public function test_una_invitada_no_autenticada_es_redirigida_al_login(): void
    {
        $this->get('/chat')->assertRedirect(route('login'));
        $this->post('/chat', ['texto' => 'hola'])->assertRedirect(route('login'));
    }

    /**
     * RF-CH02: el indicador de no leídos cuenta los mensajes de otras
     * personas posteriores a la última visita, y se reinicia al visitar
     * `/chat`. Los mensajes propios nunca cuentan como no leídos.
     */
    public function test_el_indicador_de_no_leidos_cuenta_y_se_reinicia_al_visitar_el_chat(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $profesional = Usuario::factory()->profesional()->create();

        // Antes de cualquier mensaje: 0 para las dos.
        $this->actingAs($administradora)
            ->get('/servicios')
            ->assertInertia(fn (Assert $page) => $page->where('chat.noLeidos', 0));

        $this->actingAs($profesional)->post('/chat', ['texto' => 'Mensaje de la profesional']);

        // El mensaje de la profesional no es "no leído" para ella misma.
        $this->actingAs($profesional)
            ->get('/servicios')
            ->assertInertia(fn (Assert $page) => $page->where('chat.noLeidos', 0));

        // Para la administradora, que nunca visitó el chat, cuenta como no leído.
        $this->actingAs($administradora)
            ->get('/servicios')
            ->assertInertia(fn (Assert $page) => $page->where('chat.noLeidos', 1));

        // Visitar /chat marca chat_visto_en: el indicador se reinicia.
        $this->actingAs($administradora)->get('/chat');

        $this->actingAs($administradora)
            ->get('/servicios')
            ->assertInertia(fn (Assert $page) => $page->where('chat.noLeidos', 0));
    }

    /**
     * RF-CH02: una clienta nunca tiene mensajes no leídos (no accede al chat).
     */
    public function test_el_indicador_de_no_leidos_es_siempre_cero_para_una_clienta(): void
    {
        $clienta = Usuario::factory()->create();
        $administradora = Usuario::factory()->administradora()->create();
        Mensaje::factory()->create(['usuario_id' => $administradora->id]);

        $this->actingAs($clienta)
            ->get('/servicios')
            ->assertInertia(fn (Assert $page) => $page->where('chat.noLeidos', 0));
    }
}
