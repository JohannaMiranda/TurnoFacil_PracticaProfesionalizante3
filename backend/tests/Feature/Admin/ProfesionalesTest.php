<?php

namespace Tests\Feature\Admin;

use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfesionalesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-M01/RF-M02: la administradora da de alta una profesional con su
     * usuario de acceso, especialidades y servicios que ofrece.
     */
    public function test_una_administradora_da_de_alta_una_profesional(): void
    {
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $administradora = $this->administradora();

        $response = $this->actingAs($administradora)->post('/admin/profesionales', [
            'nombre' => 'Cynthia',
            'apellido' => 'Miranda',
            'email' => 'cynthia@test.com',
            'telefono' => '3815551234',
            'password' => 'password123',
            'especialidades' => ['unas'],
            'servicios' => [$servicioUnas->id],
        ]);

        $response->assertRedirect(route('admin.profesionales.index'));

        $profesional = Usuario::where('email', 'cynthia@test.com')->firstOrFail();
        $this->assertSame(Rol::Profesional, $profesional->rol);
        $this->assertTrue($profesional->activo);
        $this->assertSame(['unas'], $profesional->especialidades->pluck('categoria.value')->all());
        $this->assertSame([$servicioUnas->id], $profesional->serviciosOfrecidos->pluck('id')->all());
        $this->assertSame('3815551234', $profesional->telefono);
    }

    /**
     * Devolución de la demo: el alta pide el número de celular.
     */
    public function test_no_da_de_alta_una_profesional_sin_celular(): void
    {
        $response = $this->actingAs($this->administradora())->post('/admin/profesionales', [
            'nombre' => 'Romina',
            'apellido' => 'Gómez',
            'email' => 'gomez.romy@gmail.com',
            'password' => 'password123',
            'especialidades' => ['unas'],
        ]);

        $response->assertSessionHasErrors('telefono');
        $this->assertDatabaseMissing('usuarios', ['email' => 'gomez.romy@gmail.com']);
    }

    public function test_no_da_de_alta_una_profesional_con_un_celular_invalido(): void
    {
        $response = $this->actingAs($this->administradora())->post('/admin/profesionales', [
            'nombre' => 'Romina',
            'apellido' => 'Gómez',
            'email' => 'gomez.romy@gmail.com',
            'telefono' => 'no-es-un-numero',
            'password' => 'password123',
            'especialidades' => ['unas'],
        ]);

        $response->assertSessionHasErrors('telefono');
    }

    /**
     * Solo se guardan los servicios del rubro (especialidad) elegido.
     */
    public function test_ignora_los_servicios_de_una_especialidad_no_elegida(): void
    {
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);

        $this->actingAs($this->administradora())->post('/admin/profesionales', [
            'nombre' => 'Romina',
            'apellido' => 'Gómez',
            'email' => 'gomez.romy@gmail.com',
            'telefono' => '3815551234',
            'password' => 'password123',
            'especialidades' => ['unas'],
            'servicios' => [$servicioUnas->id, $servicioPestanas->id],
        ])->assertRedirect(route('admin.profesionales.index'));

        $profesional = Usuario::where('email', 'gomez.romy@gmail.com')->firstOrFail();
        $this->assertSame([$servicioUnas->id], $profesional->serviciosOfrecidos->pluck('id')->all());
    }

    /**
     * RF-M01: hace falta al menos una especialidad.
     */
    public function test_no_da_de_alta_una_profesional_sin_especialidades(): void
    {
        $administradora = $this->administradora();

        $response = $this->actingAs($administradora)->post('/admin/profesionales', [
            'nombre' => 'Cynthia',
            'apellido' => 'Miranda',
            'email' => 'cynthia@test.com',
            'telefono' => '3815551234',
            'password' => 'password123',
            'especialidades' => [],
        ]);

        $response->assertSessionHasErrors('especialidades');
        $this->assertSame(0, Usuario::where('rol', Rol::Profesional)->count());
    }

    /**
     * RF-M01: el email debe ser único entre todos los usuarios.
     */
    public function test_no_da_de_alta_una_profesional_con_email_duplicado(): void
    {
        $administradora = $this->administradora();
        Usuario::factory()->create(['email' => 'cynthia@test.com']);

        $response = $this->actingAs($administradora)->post('/admin/profesionales', [
            'nombre' => 'Cynthia',
            'apellido' => 'Miranda',
            'email' => 'cynthia@test.com',
            'telefono' => '3815551234',
            'password' => 'password123',
            'especialidades' => ['unas'],
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * RF-M01: la administradora edita los datos, las especialidades y los
     * servicios de una profesional existente.
     */
    public function test_una_administradora_edita_una_profesional(): void
    {
        $administradora = $this->administradora();
        $profesional = $this->profesional(['unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);

        $response = $this->actingAs($administradora)->put("/admin/profesionales/{$profesional->id}", [
            'nombre' => 'Doris',
            'apellido' => 'Miranda',
            'email' => $profesional->email,
            'telefono' => '3815557890',
            'especialidades' => ['unas', 'pestanas_cejas'],
            'servicios' => [$servicioPestanas->id],
        ]);

        $response->assertRedirect(route('admin.profesionales.edit', $profesional));

        $profesional->refresh()->load(['especialidades', 'serviciosOfrecidos']);
        $this->assertSame('Doris', $profesional->nombre);
        $this->assertSame('3815557890', $profesional->telefono);
        $this->assertSame(['pestanas_cejas', 'unas'], $profesional->especialidades->pluck('categoria.value')->sort()->values()->all());
        $this->assertSame([$servicioPestanas->id], $profesional->serviciosOfrecidos->pluck('id')->all());
    }

    /**
     * RF-M04: la administradora da de baja lógica a una profesional; sus
     * turnos históricos no se tocan (no hay baja física).
     */
    public function test_una_administradora_da_de_baja_una_profesional(): void
    {
        $administradora = $this->administradora();
        $profesional = $this->profesional(['unas']);

        $response = $this->actingAs($administradora)->delete("/admin/profesionales/{$profesional->id}");

        $response->assertRedirect(route('admin.profesionales.index'));
        $this->assertFalse($profesional->refresh()->activo);
    }

    /**
     * RF-M01: el listado muestra tanto profesionales activas como inactivas.
     */
    public function test_el_listado_muestra_profesionales_activas_e_inactivas(): void
    {
        $administradora = $this->administradora();
        $this->profesional(['unas'], ['nombre' => 'Activa']);
        $this->profesional(['unas'], ['nombre' => 'Inactiva', 'activo' => false]);

        $response = $this->actingAs($administradora)->get('/admin/profesionales');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Profesionales/Index')
            ->has('profesionales', 2)
        );
    }

    /**
     * RF-M01: una clienta no puede gestionar profesionales.
     */
    public function test_una_clienta_no_puede_dar_de_alta_una_profesional(): void
    {
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->post('/admin/profesionales', [
            'nombre' => 'Cynthia',
            'apellido' => 'Miranda',
            'email' => 'cynthia@test.com',
            'telefono' => '3815551234',
            'password' => 'password123',
            'especialidades' => ['unas'],
        ]);

        $response->assertForbidden();
    }

    /**
     * RF-M01: una profesional no puede gestionar otras profesionales.
     */
    public function test_una_profesional_no_puede_ver_el_listado_de_profesionales(): void
    {
        $profesional = $this->profesional(['unas']);

        $response = $this->actingAs($profesional)->get('/admin/profesionales');

        $response->assertForbidden();
    }

    /**
     * RF-M01: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $response = $this->get('/admin/profesionales');

        $response->assertRedirect(route('login'));
    }

    private function administradora(): Usuario
    {
        return Usuario::factory()->administradora()->create();
    }

    /**
     * @param  list<string>  $especialidades
     * @param  array<string, mixed>  $atributos
     */
    private function profesional(array $especialidades, array $atributos = []): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create($atributos);

        foreach ($especialidades as $categoria) {
            $profesional->especialidades()->create(['categoria' => $categoria]);
        }

        return $profesional;
    }
}
