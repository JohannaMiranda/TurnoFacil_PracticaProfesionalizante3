<?php

namespace Tests\Feature\Servicios;

use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditarServicioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-05: la administradora edita nombre, duración y precio de un servicio.
     */
    public function test_una_administradora_edita_un_servicio_con_datos_validos(): void
    {
        $servicio = Servicio::factory()->create([
            'nombre' => 'Esmaltado tradicional',
            'duracion_min' => 30,
            'duracion_max' => 30,
            'precio' => 3500,
        ]);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Esmaltado tradicional premium',
            'duracion_min' => 45,
            'duracion_max' => 45,
            'precio' => 4200,
        ]);

        $response->assertRedirect(route('admin.servicios.index'));
        $response->assertSessionHas('exito');

        $this->assertDatabaseHas('servicios', [
            'id' => $servicio->id,
            'nombre' => 'Esmaltado tradicional premium',
            'duracion_min' => 45,
            'duracion_max' => 45,
            'precio' => 4200,
        ]);
    }

    /**
     * RF-05: un turno ya reservado conserva el precio y la duración vigentes
     * al momento de la reserva, aunque luego se edite el servicio.
     */
    public function test_editar_un_servicio_no_afecta_los_turnos_ya_reservados(): void
    {
        $servicio = Servicio::factory()->create([
            'duracion_min' => 30,
            'duracion_max' => 30,
            'precio' => 3500,
        ]);
        $turno = Turno::factory()->create([
            'servicio_id' => $servicio->id,
            'hora_inicio' => '09:00',
            'hora_fin' => '09:30',
            'precio_servicio' => 3500,
        ]);
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => $servicio->nombre,
            'duracion_min' => 60,
            'duracion_max' => 60,
            'precio' => 6000,
        ]);

        $turno->refresh();

        $this->assertSame('09:30', $turno->hora_fin);
        $this->assertSame('3500.00', $turno->precio_servicio);
    }

    /**
     * RF-05: una clienta no puede editar servicios.
     */
    public function test_una_clienta_no_puede_editar_un_servicio(): void
    {
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Otro nombre',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'nombre' => 'Esmaltado tradicional']);
    }

    /**
     * RF-05: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $servicio = Servicio::factory()->create();

        $response = $this->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Otro nombre',
        ]);

        $response->assertRedirect(route('login'));
    }

    /**
     * RF-05: mismas validaciones que el alta — el nombre es obligatorio.
     */
    public function test_no_edita_un_servicio_sin_nombre(): void
    {
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => '',
        ]);

        $response->assertSessionHasErrors('nombre');
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'nombre' => 'Esmaltado tradicional']);
    }

    /**
     * RF-05: mismas validaciones que el alta — la duración mínima debe ser mayor a 0.
     */
    public function test_no_edita_un_servicio_con_duracion_invalida(): void
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 30, 'duracion_max' => 30]);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => $servicio->nombre,
            'duracion_min' => 0,
            'duracion_max' => 0,
        ]);

        $response->assertSessionHasErrors('duracion_min');
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'duracion_min' => 30, 'duracion_max' => 30]);
    }

    /**
     * RF-05: mismas validaciones que el alta — el precio no puede ser negativo.
     */
    public function test_no_edita_un_servicio_con_precio_negativo(): void
    {
        $servicio = Servicio::factory()->create(['precio' => 3500]);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => $servicio->nombre,
            'precio' => -1,
        ]);

        $response->assertSessionHasErrors('precio');
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'precio' => '3500.00']);
    }

    /**
     * RF-05: no se permite tomar el nombre de otro servicio activo.
     */
    public function test_no_edita_un_servicio_con_el_nombre_de_otro_servicio_activo(): void
    {
        Servicio::factory()->create(['nombre' => 'Manicura spa']);
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Manicura spa',
        ]);

        $response->assertSessionHasErrors('nombre');
    }

    /**
     * RF-05: un servicio puede guardarse conservando su propio nombre.
     */
    public function test_edita_un_servicio_conservando_su_propio_nombre(): void
    {
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional', 'precio' => 3500]);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Esmaltado tradicional',
            'precio' => 4000,
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'precio' => '4000.00']);
    }

    /**
     * RF-05: al editar sí se permite tomar el nombre de un servicio dado de baja,
     * igual que al dar de alta (la unicidad solo aplica entre servicios activos).
     */
    public function test_edita_un_servicio_tomando_el_nombre_de_un_servicio_inactivo(): void
    {
        Servicio::factory()->inactivo()->create(['nombre' => 'Manicura spa']);
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Manicura spa',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'nombre' => 'Manicura spa']);
    }

    /**
     * RF-05: el campo 'activo' no forma parte de los datos editables desde este
     * formulario (la baja lógica tiene su propio flujo, RF-06); enviarlo no debe
     * tener efecto.
     */
    public function test_editar_un_servicio_no_modifica_el_campo_activo(): void
    {
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Esmaltado tradicional',
            'activo' => false,
        ]);

        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'activo' => true]);
    }

    /**
     * RF-05: un servicio dado de baja lógica no puede editarse.
     */
    public function test_no_se_puede_editar_un_servicio_dado_de_baja(): void
    {
        $servicio = Servicio::factory()->inactivo()->create();
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->put("/servicios/{$servicio->id}", [
            ...$this->datosValidos(),
            'nombre' => 'Nuevo nombre',
        ]);

        $response->assertNotFound();
    }

    /**
     * RF-05: el formulario de edición de un servicio dado de baja tampoco es accesible.
     */
    public function test_no_se_puede_ver_el_formulario_de_edicion_de_un_servicio_dado_de_baja(): void
    {
        $servicio = Servicio::factory()->inactivo()->create();
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->get("/servicios/{$servicio->id}/editar");

        $response->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidos(): array
    {
        return [
            'nombre' => 'Esmaltado tradicional',
            'categoria' => 'unas',
            'duracion_min' => 30,
            'duracion_max' => 30,
            'es_adicional' => false,
            'precio' => 3500,
        ];
    }
}
