<?php

namespace Tests\Feature\Disponibilidad;

use App\Models\Disponibilidad;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConfigurarDisponibilidadTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administradora;

    private Usuario $manicurista;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administradora = Usuario::factory()->administradora()->create();
        $this->manicurista = $this->profesionalCon(['unas']);
    }

    /**
     * RF-08/RF-D01: la administradora agrega una franja para una profesional,
     * en una de sus categorías.
     */
    public function test_la_administradora_agrega_una_franja_para_una_profesional(): void
    {
        $response = $this->agregarFranja();

        $response->assertRedirect(route('disponibilidad.index'));
        $this->assertDatabaseHas('disponibilidades', [
            'profesional_id' => $this->manicurista->id,
            'categoria' => 'unas',
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
            'permite_combo_mixto' => false,
            'solo_combos' => false,
        ]);
    }

    /**
     * RF-D02/RF-D04: la franja puede marcarse para combo mixto y solo combos.
     */
    public function test_la_franja_puede_admitir_combo_mixto_y_solo_combos(): void
    {
        $this->agregarFranja(['permite_combo_mixto' => true, 'solo_combos' => true])->assertSessionHasNoErrors();

        $franja = Disponibilidad::firstOrFail();
        $this->assertTrue($franja->permite_combo_mixto);
        $this->assertTrue($franja->solo_combos);
    }

    /**
     * RF-D01: la categoría tiene que ser una especialidad de la profesional.
     */
    public function test_no_agrega_una_franja_en_una_categoria_que_la_profesional_no_ofrece(): void
    {
        $this->agregarFranja(['categoria' => 'pestanas_cejas'])->assertSessionHasErrors('categoria');

        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-D01: la franja tiene que ser de una profesional activa, no de otro rol.
     */
    public function test_no_agrega_una_franja_a_nombre_de_alguien_que_no_es_profesional(): void
    {
        $this->agregarFranja(['profesional_id' => $this->administradora->id])->assertSessionHasErrors('profesional_id');

        $inactiva = $this->profesionalCon(['unas'], activo: false);
        $this->agregarFranja(['profesional_id' => $inactiva->id])->assertSessionHasErrors('profesional_id');

        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-08: la hora de inicio debe ser menor a la hora de fin.
     */
    public function test_no_agrega_una_franja_con_hora_de_inicio_posterior_o_igual_a_la_de_fin(): void
    {
        $this->agregarFranja(['hora_inicio' => '18:00', 'hora_fin' => '09:00'])->assertSessionHasErrors('hora_fin');
        $this->agregarFranja(['hora_inicio' => '09:00', 'hora_fin' => '09:00'])->assertSessionHasErrors('hora_fin');

        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-D01: no se superponen dos franjas de la misma profesional el mismo
     * día, aunque sean de categorías distintas.
     */
    public function test_no_agrega_una_franja_superpuesta_de_la_misma_profesional(): void
    {
        $profesional = $this->profesionalCon(['unas', 'pestanas_cejas']);
        $this->franjaDe($profesional, 'unas', '09:00', '13:00');

        $this->agregarFranja([
            'profesional_id' => $profesional->id,
            'categoria' => 'pestanas_cejas',
            'hora_inicio' => '12:00',
            'hora_fin' => '15:00',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame(1, Disponibilidad::count());
    }

    /**
     * RF-T01: dos profesionales distintas sí pueden tener franjas superpuestas.
     */
    public function test_dos_profesionales_distintas_pueden_coincidir_en_horario(): void
    {
        $otra = $this->profesionalCon(['unas']);
        $this->franjaDe($otra, 'unas', '09:00', '12:00');

        $this->agregarFranja()->assertSessionHasNoErrors();

        $this->assertSame(2, Disponibilidad::count());
    }

    /**
     * RF-08: sí se permiten franjas del mismo día que no se superponen, y
     * el mismo horario en días distintos.
     */
    public function test_agrega_franjas_que_no_se_superponen(): void
    {
        $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $this->agregarFranja(['hora_inicio' => '14:00', 'hora_fin' => '20:00'])->assertSessionHasNoErrors();
        $this->agregarFranja(['dia_semana' => 'martes'])->assertSessionHasNoErrors();

        $this->assertSame(3, Disponibilidad::count());
    }

    /**
     * RF-D01: el listado muestra las franjas de todas las profesionales y las
     * profesionales activas con sus especialidades, para el formulario.
     */
    public function test_el_listado_muestra_las_franjas_de_las_profesionales(): void
    {
        $lashista = $this->profesionalCon(['pestanas_cejas']);
        $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');
        $this->franjaDe($lashista, 'pestanas_cejas', '14:00', '20:00');

        $response = $this->actingAs($this->administradora)->get('/disponibilidad');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Disponibilidad/Index')
            ->has('franjas', 2)
            ->where('franjas.0.profesional_id', $this->manicurista->id)
            ->where('franjas.1.categoria', 'pestanas_cejas')
            ->has('profesionales', 2)
        );
    }

    /**
     * RF-08: la administradora elimina la franja de cualquier profesional.
     */
    public function test_la_administradora_elimina_la_franja_de_una_profesional(): void
    {
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $response = $this->actingAs($this->administradora)->delete("/disponibilidad/{$franja->id}");

        $response->assertRedirect(route('disponibilidad.index'));
        $this->assertDatabaseMissing('disponibilidades', ['id' => $franja->id]);
    }

    /**
     * Devolución de la demo: la administradora edita el horario de una franja.
     */
    public function test_la_administradora_edita_una_franja(): void
    {
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $response = $this->editarFranja($franja, [
            'dia_semana' => 'martes',
            'hora_inicio' => '10:00',
            'hora_fin' => '13:30',
            'solo_combos' => true,
        ]);

        $response->assertRedirect(route('disponibilidad.index'));
        $response->assertSessionHas('exito');
        $this->assertDatabaseHas('disponibilidades', [
            'id' => $franja->id,
            'profesional_id' => $this->manicurista->id,
            'dia_semana' => 'martes',
            'hora_inicio' => '10:00',
            'hora_fin' => '13:30',
            'solo_combos' => true,
        ]);
    }

    public function test_editar_una_franja_sin_cambiar_el_horario_no_choca_consigo_misma(): void
    {
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $this->editarFranja($franja, ['hora_fin' => '12:30'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('disponibilidades', ['id' => $franja->id, 'hora_fin' => '12:30']);
    }

    public function test_no_edita_una_franja_para_que_se_superponga_con_otra_de_la_misma_profesional(): void
    {
        $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');
        $otra = $this->franjaDe($this->manicurista, 'unas', '14:00', '16:00');

        $response = $this->editarFranja($otra, ['hora_inicio' => '11:00', 'hora_fin' => '15:00']);

        $response->assertSessionHasErrors('hora_inicio');
        $this->assertDatabaseHas('disponibilidades', ['id' => $otra->id, 'hora_inicio' => '14:00']);
    }

    public function test_no_edita_una_franja_con_hora_de_inicio_posterior_a_la_de_fin(): void
    {
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $this->editarFranja($franja, ['hora_inicio' => '13:00', 'hora_fin' => '12:00'])->assertSessionHasErrors('hora_fin');
    }

    public function test_no_edita_una_franja_a_una_categoria_que_la_profesional_no_ofrece(): void
    {
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $this->editarFranja($franja, ['categoria' => 'pestanas_cejas'])->assertSessionHasErrors('categoria');
    }

    public function test_editar_una_franja_no_cambia_la_profesional(): void
    {
        $otra = $this->profesionalCon(['unas']);
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $this->editarFranja($franja, ['profesional_id' => $otra->id, 'dia_semana' => 'jueves']);

        $this->assertSame($this->manicurista->id, $franja->refresh()->profesional_id);
    }

    public function test_una_profesional_no_puede_editar_una_franja(): void
    {
        $franja = $this->franjaDe($this->manicurista, 'unas', '09:00', '12:00');

        $this->actingAs($this->manicurista)->put("/disponibilidad/{$franja->id}", [
            'categoria' => 'unas', 'dia_semana' => 'martes', 'hora_inicio' => '10:00', 'hora_fin' => '11:00',
        ])->assertForbidden();

        $this->assertDatabaseHas('disponibilidades', ['id' => $franja->id, 'dia_semana' => 'lunes']);
    }

    /**
     * La profesional no carga sus propios horarios: los pide a la
     * administradora por el chat interno.
     */
    public function test_una_profesional_no_puede_configurar_disponibilidad(): void
    {
        $this->actingAs($this->manicurista)->get('/disponibilidad')->assertForbidden();
        $this->actingAs($this->manicurista)->post('/disponibilidad', [
            'profesional_id' => $this->manicurista->id,
            'categoria' => 'unas',
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
        ])->assertForbidden();

        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-08: una clienta no puede ver ni configurar disponibilidad.
     */
    public function test_una_clienta_no_puede_configurar_disponibilidad(): void
    {
        $clienta = Usuario::factory()->create();

        $this->actingAs($clienta)->get('/disponibilidad')->assertForbidden();
        $this->actingAs($clienta)->post('/disponibilidad', [
            'profesional_id' => $this->manicurista->id,
            'categoria' => 'unas',
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
        ])->assertForbidden();

        $this->assertSame(0, Disponibilidad::count());
    }

    /**
     * RF-08: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $this->get('/disponibilidad')->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function agregarFranja(array $datos = []): TestResponse
    {
        return $this->actingAs($this->administradora)->post('/disponibilidad', [
            'profesional_id' => $this->manicurista->id,
            'categoria' => 'unas',
            'dia_semana' => 'lunes',
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
            ...$datos,
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function editarFranja(Disponibilidad $franja, array $datos = []): TestResponse
    {
        return $this->actingAs($this->administradora)->put("/disponibilidad/{$franja->id}", [
            'categoria' => $franja->categoria->value,
            'dia_semana' => $franja->dia_semana->value,
            'hora_inicio' => substr((string) $franja->hora_inicio, 0, 5),
            'hora_fin' => substr((string) $franja->hora_fin, 0, 5),
            ...$datos,
        ]);
    }

    /**
     * @param  list<string>  $categorias
     */
    private function profesionalCon(array $categorias, bool $activo = true): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create(['activo' => $activo]);

        foreach ($categorias as $categoria) {
            $profesional->especialidades()->create(['categoria' => $categoria]);
        }

        return $profesional;
    }

    private function franjaDe(Usuario $profesional, string $categoria, string $horaInicio, string $horaFin): Disponibilidad
    {
        return Disponibilidad::factory()->create([
            'profesional_id' => $profesional->id,
            'categoria' => $categoria,
            'dia_semana' => 'lunes',
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
        ]);
    }
}
