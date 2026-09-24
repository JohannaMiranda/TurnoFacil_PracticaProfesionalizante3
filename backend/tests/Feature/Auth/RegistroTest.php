<?php

namespace Tests\Feature\Auth;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-01: datos válidos crean la cuenta, inician sesión y redirigen.
     */
    public function test_registra_una_clienta_con_datos_validos(): void
    {
        $response = $this->post('/registro', [
            'nombre' => 'Ana',
            'apellido' => 'Gómez',
            'email' => 'ana@example.com',
            'telefono' => '3814000000',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('usuarios', [
            'email' => 'ana@example.com',
            'rol' => Rol::Clienta->value,
        ]);
    }

    /**
     * RF-01: email ya existente muestra error y no crea la cuenta.
     */
    public function test_no_registra_con_un_email_ya_existente(): void
    {
        Usuario::factory()->create(['email' => 'ana@example.com']);

        $response = $this->post('/registro', [
            'nombre' => 'Ana',
            'apellido' => 'Gómez',
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(1, Usuario::where('email', 'ana@example.com')->count());
    }

    /**
     * RF-01: la contraseña debe tener al menos 8 caracteres.
     */
    public function test_no_registra_con_password_corta(): void
    {
        $response = $this->post('/registro', [
            'nombre' => 'Ana',
            'apellido' => 'Gómez',
            'email' => 'ana@example.com',
            'password' => '1234567',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertSame(0, Usuario::where('email', 'ana@example.com')->count());
    }
}
