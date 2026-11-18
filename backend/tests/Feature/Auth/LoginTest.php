<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-02: credenciales válidas inician sesión.
     */
    public function test_inicia_sesion_con_credenciales_validas(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    }

    /**
     * RF-02: email inexistente muestra un error genérico, sin revelar cuál dato falló.
     */
    public function test_no_inicia_sesion_con_email_inexistente(): void
    {
        $response = $this->post('/login', [
            'email' => 'no-existe@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * RF-02: contraseña incorrecta muestra el mismo error genérico, sin revelar cuál dato falló.
     */
    public function test_no_inicia_sesion_con_password_incorrecta(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'ana@example.com',
            'password' => 'password-incorrecta',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * Seguridad: tras 5 intentos fallidos el login se bloquea, incluso con la clave correcta.
     */
    public function test_bloquea_el_login_tras_demasiados_intentos_fallidos(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'incorrecta']);
        }

        $response = $this->post('/login', [
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * Seguridad: un login correcto reinicia el contador de intentos fallidos.
     */
    public function test_login_correcto_reinicia_el_contador_de_intentos(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'incorrecta']);
        }
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password123']);
        $this->assertAuthenticated();
        $this->post('/logout');

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'incorrecta']);
        }
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password123']);

        $this->assertAuthenticated();
    }
}
