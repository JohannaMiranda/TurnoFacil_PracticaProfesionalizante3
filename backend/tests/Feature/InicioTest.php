<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InicioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Sin sesión, la página de inicio muestra la bienvenida.
     */
    public function test_sin_sesion_muestra_la_bienvenida(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Welcome'));
    }

    /**
     * La clienta empieza por el catálogo de servicios.
     */
    public function test_la_clienta_va_al_catalogo(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs($clienta)->get('/')->assertRedirect(route('servicios.index'));
    }

    /**
     * La profesional empieza por su agenda propia (RF-P01).
     */
    public function test_la_profesional_va_a_su_agenda(): void
    {
        $profesional = Usuario::factory()->profesional()->create();

        $this->actingAs($profesional)->get('/')->assertRedirect(route('profesional.agenda.index'));
    }

    /**
     * La administradora empieza por la agenda general (RF-14).
     */
    public function test_la_administradora_va_a_la_agenda(): void
    {
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->get('/')->assertRedirect(route('admin.agenda.index'));
    }
}
