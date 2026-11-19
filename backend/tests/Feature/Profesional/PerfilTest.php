<?php

namespace Tests\Feature\Profesional;

use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Devolución de la demo: cada profesional ve sus datos (nombre y apellido,
     * celular, correo) y lo que realiza.
     */
    public function test_la_profesional_ve_sus_datos_y_lo_que_realiza(): void
    {
        $profesional = Usuario::factory()->profesional()->create([
            'nombre' => 'Romina',
            'apellido' => 'Gómez',
            'telefono' => '3815551234',
            'email' => 'gomez.romy@gmail.com',
        ]);
        $profesional->especialidades()->createMany([['categoria' => 'unas'], ['categoria' => 'pestanas_cejas']]);
        $servicio = Servicio::factory()->create(['categoria' => 'unas', 'nombre' => 'Esmaltado semipermanente']);
        $profesional->serviciosOfrecidos()->attach($servicio);

        $this->actingAs($profesional)->get('/mi-perfil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profesional/Perfil')
                ->where('perfil.nombre', 'Romina')
                ->where('perfil.apellido', 'Gómez')
                ->where('perfil.telefono', '3815551234')
                ->where('perfil.email', 'gomez.romy@gmail.com')
                ->where('perfil.especialidades', ['pestanas_cejas', 'unas'])
                ->where('perfil.servicios.0.nombre', 'Esmaltado semipermanente'));
    }

    public function test_el_perfil_no_incluye_los_datos_de_otra_profesional(): void
    {
        Usuario::factory()->profesional()->create(['email' => 'otra@test.com']);
        $profesional = Usuario::factory()->profesional()->create(['email' => 'propia@test.com']);

        $this->actingAs($profesional)->get('/mi-perfil')
            ->assertInertia(fn (Assert $page) => $page->where('perfil.email', 'propia@test.com'));
    }

    public function test_una_clienta_no_accede_al_perfil_de_profesional(): void
    {
        $this->actingAs(Usuario::factory()->create())->get('/mi-perfil')->assertForbidden();
    }

    public function test_una_administradora_no_accede_al_perfil_de_profesional(): void
    {
        $this->actingAs(Usuario::factory()->administradora()->create())->get('/mi-perfil')->assertForbidden();
    }

    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $this->get('/mi-perfil')->assertRedirect(route('login'));
    }
}
