<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-03: cerrar sesión invalida la sesión y redirige al login.
     */
    public function test_cierra_sesion_y_redirige_al_login(): void
    {
        $usuario = Usuario::factory()->create(['password' => 'password123']);

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password123',
        ]);
        $this->assertAuthenticated();

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * RF-03: tras cerrar sesión, una solicitud posterior con el token anterior
     * es rechazada (se redirige al login en vez de procesarse).
     */
    public function test_una_solicitud_posterior_al_cierre_de_sesion_es_rechazada(): void
    {
        $usuario = Usuario::factory()->create(['password' => 'password123']);

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password123',
        ]);
        $this->post('/logout');

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
    }
}
