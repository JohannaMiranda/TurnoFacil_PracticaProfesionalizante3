<?php

namespace Tests\Feature\Combos;

use App\Models\Combo;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReservarComboTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-C04: solo se ofrecen horarios de profesionales que ofrecen TODOS
     * los servicios del combo.
     */
    public function test_solo_se_ofrecen_horarios_de_profesionales_que_ofrecen_todos_los_servicios(): void
    {
        $clienta = Usuario::factory()->create();
        [$servicioA, $servicioB] = [
            Servicio::factory()->create(['categoria' => 'unas']),
            Servicio::factory()->create(['categoria' => 'unas']),
        ];
        $combo = $this->crearCombo([$servicioA, $servicioB]);

        // Completa ofrece los dos servicios del combo; Parcial solo uno.
        $completa = $this->profesionalCon([$servicioA, $servicioB], 'unas');
        $this->profesionalCon([$servicioA], 'unas');

        $this->actingAs($clienta)
            ->get("/reservar/combo/{$combo->id}/horarios?fecha=2026-10-12")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/HorariosCombo')
                ->has('profesionales', 1)
                ->where('profesionales.0.id', $completa->id));
    }

    /**
     * RF-C02/RF-C03: la reserva de un combo usa su precio y su duración fija
     * (120 minutos), no la suma de los servicios por separado.
     */
    public function test_la_reserva_de_un_combo_usa_su_precio_y_duracion_fija(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioA = Servicio::factory()->create(['categoria' => 'unas', 'duracion_min' => 60, 'duracion_max' => 60, 'precio' => 10000]);
        $servicioB = Servicio::factory()->create(['categoria' => 'unas', 'duracion_min' => 60, 'duracion_max' => 60, 'precio' => 20000]);
        $combo = $this->crearCombo([$servicioA, $servicioB]);
        $profesional = $this->profesionalCon([$servicioA, $servicioB], 'unas');

        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
        ])->assertSessionHasNoErrors();

        $turno = Turno::firstOrFail();
        $this->assertSame($combo->id, $turno->combo_id);
        $this->assertSame($profesional->id, $turno->profesional_id);
        $this->assertSame('24000.00', $turno->precio_total);
        $this->assertSame(120, $turno->duracion_total);
        $this->assertSame('12:00', $turno->hora_fin);
    }

    /**
     * RF-C06: un combo que mezcla categorías solo se ofrece en los días que
     * admiten combos mixtos.
     */
    public function test_un_combo_mixto_solo_se_ofrece_en_dias_que_admiten_combos_mixtos(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas', 'duracion_min' => 60, 'duracion_max' => 60]);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas', 'duracion_min' => 60, 'duracion_max' => 60]);
        $comboMixto = $this->crearCombo([$servicioUnas, $servicioPestanas]);

        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach([$servicioUnas->id, $servicioPestanas->id]);
        // Lunes: admite combo mixto. Miércoles: uñas, pero NO admite mixto.
        Disponibilidad::create([
            'profesional_id' => $profesional->id, 'dia_semana' => 'lunes',
            'categoria' => 'unas', 'permite_combo_mixto' => true,
            'hora_inicio' => '09:00', 'hora_fin' => '12:00',
        ]);
        Disponibilidad::create([
            'profesional_id' => $profesional->id, 'dia_semana' => 'miercoles',
            'categoria' => 'unas', 'permite_combo_mixto' => false,
            'hora_inicio' => '09:00', 'hora_fin' => '12:00',
        ]);

        // Lunes 12/10: el combo mixto sí se ofrece (franja 09:00-12:00, 120
        // min de duración: el último inicio posible es 10:00, que termina
        // justo a las 12:00).
        $this->actingAs($clienta)
            ->get("/reservar/combo/{$comboMixto->id}/horarios?fecha=2026-10-12&profesional_id={$profesional->id}")
            ->assertInertia(fn (Assert $page) => $page->where('horarios', ['09:00', '09:30', '10:00']));

        // Miércoles 14/10: el mismo combo mixto no se ofrece (no admite mixto ese día).
        $this->actingAs($clienta)
            ->get("/reservar/combo/{$comboMixto->id}/horarios?fecha=2026-10-14&profesional_id={$profesional->id}")
            ->assertInertia(fn (Assert $page) => $page->where('horarios', []));
    }

    /**
     * RF-C05: un combo dado de baja no admite reservas nuevas.
     */
    public function test_no_reserva_un_combo_dado_de_baja(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioA = Servicio::factory()->create();
        $servicioB = Servicio::factory()->create();
        $combo = $this->crearCombo([$servicioA, $servicioB]);
        $combo->update(['activo' => false]);

        $this->actingAs($clienta)
            ->get("/reservar/combo/{$combo->id}/horarios?fecha=2026-10-12")
            ->assertNotFound();
    }

    /**
     * @param  array<Servicio>  $servicios
     */
    private function crearCombo(array $servicios): Combo
    {
        $administradora = Usuario::factory()->administradora()->create();
        $combo = Combo::create([
            'nombre' => 'Combo de prueba',
            'precio' => array_sum(array_map(fn ($s) => $s->precio, $servicios)) * 0.8,
            'duracion_minutos' => 120,
            'activo' => true,
            'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync(array_map(fn ($s) => $s->id, $servicios));

        return $combo;
    }

    /**
     * @param  array<Servicio>  $servicios
     */
    private function profesionalCon(array $servicios, string $categoria): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach(array_map(fn ($s) => $s->id, $servicios));

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => 'lunes',
            'categoria' => $categoria,
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
        ]);

        return $profesional;
    }
}
