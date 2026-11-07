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

/**
 * Un combo mixto (uñas + pestañas y cejas a la vez, RF-C06) lo atienden dos
 * profesionales a la vez sobre un único turno, una por categoría. Reemplaza
 * el escenario viejo de ReservarComboTest (una sola profesional con ambas
 * categorías), que ya no es válido: ahora hacen falta dos profesionales
 * distintas y libres a la vez.
 */
class ReservarComboMixtoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 07:00 hs.
        Carbon::setTestNow(Carbon::parse('2026-10-05 07:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-C06: se ofrecen y reservan horarios de combo mixto cuando hay un
     * par de profesionales (una de cada categoría) libres a la vez; el turno
     * guarda, por cada servicio, qué profesional lo atiende.
     */
    public function test_reserva_un_combo_mixto_con_el_par_de_profesionales_libre(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas', 'precio' => 10000]);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas', 'precio' => 20000]);
        $combo = $this->crearCombo([$servicioUnas, $servicioPestanas]);

        $profUnas = $this->profesionalMixta('lunes', '08:00', '12:00', $servicioUnas);
        $profPestanas = $this->profesionalMixta('lunes', '08:00', '12:00', $servicioPestanas);

        $this->actingAs($clienta)
            ->get("/reservar/combo/{$combo->id}/horarios?fecha=2026-10-12")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/HorariosCombo')
                ->where('mixto', true)
                ->where('profesionales', [])
                ->where('horarios', ['08:00', '08:30', '09:00', '09:30', '10:00']));

        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '08:00',
        ])->assertSessionHasNoErrors();

        $turno = Turno::firstOrFail();
        $this->assertSame($combo->id, $turno->combo_id);
        $this->assertSame(min($profUnas->id, $profPestanas->id), $turno->profesional_id);
        $this->assertSame('10:00', $turno->hora_fin);
        $this->assertSame('24000.00', $turno->precio_total);

        $this->assertSame(
            $profUnas->id,
            $turno->adicionales->firstWhere('servicio_id', $servicioUnas->id)->profesional_id,
        );
        $this->assertSame(
            $profPestanas->id,
            $turno->adicionales->firstWhere('servicio_id', $servicioPestanas->id)->profesional_id,
        );
    }

    /**
     * RF-C06: un segundo combo mixto superpuesto con el primero se rechaza
     * si no queda ningún par de profesionales libre a la vez.
     */
    public function test_rechaza_un_segundo_combo_mixto_superpuesto_sin_par_libre(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);
        $combo = $this->crearCombo([$servicioUnas, $servicioPestanas]);

        $this->profesionalMixta('lunes', '08:00', '12:00', $servicioUnas);
        $this->profesionalMixta('lunes', '08:00', '12:00', $servicioPestanas);

        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id, 'fecha' => '2026-10-12', 'hora_inicio' => '08:00',
        ])->assertSessionHasNoErrors();

        // 09:00 se superpone con el turno de 08:00-10:00 recién creado, y no
        // hay una tercera profesional de ninguna de las dos categorías.
        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id, 'fecha' => '2026-10-12', 'hora_inicio' => '09:00',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame(1, Turno::count());
    }

    /**
     * RF-C06: un combo mixto se ofrece en paralelo en otro turno del mismo
     * día si hay otra pareja de profesionales libre en ese horario (p. ej.
     * la tarde del lunes con otra profesional de uñas, igual que en el
     * horario real: Lelia a la mañana y Cynthia a la tarde, ambas con Doris).
     */
    public function test_ofrece_un_segundo_combo_mixto_en_paralelo_con_otra_pareja(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);
        $combo = $this->crearCombo([$servicioUnas, $servicioPestanas]);

        $profUnasManana = $this->profesionalMixta('lunes', '08:00', '12:00', $servicioUnas);
        $profPestanas = $this->profesionalMixta('lunes', '08:00', '20:00', $servicioPestanas);
        $profUnasTarde = $this->profesionalMixta('lunes', '14:00', '20:00', $servicioUnas);

        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id, 'fecha' => '2026-10-12', 'hora_inicio' => '08:00',
        ])->assertSessionHasNoErrors();

        // 14:00 no se superpone con el turno de la mañana (termina a las
        // 10:00) y hay otra profesional de uñas libre esa tarde.
        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id, 'fecha' => '2026-10-12', 'hora_inicio' => '14:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Turno::count());
        $this->assertSame($profUnasManana->id, Turno::orderBy('id')->first()->adicionales->firstWhere('servicio_id', $servicioUnas->id)->profesional_id);
        $this->assertSame($profUnasTarde->id, Turno::orderBy('id')->get()->last()->adicionales->firstWhere('servicio_id', $servicioUnas->id)->profesional_id);
        $this->assertSame($profPestanas->id, Turno::orderBy('id')->get()->last()->adicionales->firstWhere('servicio_id', $servicioPestanas->id)->profesional_id);
    }

    /**
     * RF-C06: un día que no admite combo mixto (sin ninguna franja
     * `permite_combo_mixto`) no ofrece horarios para un combo mixto, aunque
     * ambas profesionales trabajen ese día en su propia categoría.
     */
    public function test_un_dia_sin_franja_de_combo_mixto_no_ofrece_el_combo_mixto(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioUnas = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioPestanas = Servicio::factory()->create(['categoria' => 'pestanas_cejas']);
        $combo = $this->crearCombo([$servicioUnas, $servicioPestanas]);

        $profUnas = Usuario::factory()->profesional()->create();
        $profUnas->serviciosOfrecidos()->attach($servicioUnas);
        Disponibilidad::create([
            'profesional_id' => $profUnas->id, 'dia_semana' => 'miercoles',
            'categoria' => 'unas', 'permite_combo_mixto' => false, 'solo_combos' => true,
            'hora_inicio' => '14:00', 'hora_fin' => '20:00',
        ]);

        $profPestanas = Usuario::factory()->profesional()->create();
        $profPestanas->serviciosOfrecidos()->attach($servicioPestanas);
        Disponibilidad::create([
            'profesional_id' => $profPestanas->id, 'dia_semana' => 'miercoles',
            'categoria' => 'pestanas_cejas', 'permite_combo_mixto' => false,
            'hora_inicio' => '14:00', 'hora_fin' => '20:00',
        ]);

        $this->actingAs($clienta)
            ->get("/reservar/combo/{$combo->id}/horarios?fecha=2026-10-14")
            ->assertInertia(fn (Assert $page) => $page
                ->where('mixto', true)
                ->where('horarios', []));
    }

    /**
     * RF-C03/RF-C06: en un día "solo combos de uñas" (miércoles), tres
     * profesionales de uñas distintas pueden tener, cada una, un combo de
     * uñas propio a la misma hora — son agendas independientes.
     */
    public function test_tres_combos_de_unas_simultaneos_con_profesionales_distintas(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioA = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioB = Servicio::factory()->create(['categoria' => 'unas']);
        $combo = $this->crearCombo([$servicioA, $servicioB]);

        foreach (range(1, 3) as $_) {
            $profesional = Usuario::factory()->profesional()->create();
            $profesional->serviciosOfrecidos()->attach([$servicioA->id, $servicioB->id]);
            Disponibilidad::create([
                'profesional_id' => $profesional->id, 'dia_semana' => 'miercoles',
                'categoria' => 'unas', 'permite_combo_mixto' => false, 'solo_combos' => true,
                'hora_inicio' => '14:00', 'hora_fin' => '20:00',
            ]);
        }

        foreach (range(1, 3) as $_) {
            $this->actingAs($clienta)->post('/turnos', [
                'combo_id' => $combo->id, 'fecha' => '2026-10-14', 'hora_inicio' => '15:00',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(3, Turno::count());
        $this->assertSame(3, Turno::distinct('profesional_id')->count('profesional_id'));
    }

    /**
     * RF-C03: dos combos superpuestos con la MISMA profesional se rechazan.
     */
    public function test_rechaza_dos_combos_de_unas_superpuestos_con_la_misma_profesional(): void
    {
        $clienta = Usuario::factory()->create();
        $servicioA = Servicio::factory()->create(['categoria' => 'unas']);
        $servicioB = Servicio::factory()->create(['categoria' => 'unas']);
        $combo = $this->crearCombo([$servicioA, $servicioB]);

        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach([$servicioA->id, $servicioB->id]);
        Disponibilidad::create([
            'profesional_id' => $profesional->id, 'dia_semana' => 'miercoles',
            'categoria' => 'unas', 'permite_combo_mixto' => false, 'solo_combos' => true,
            'hora_inicio' => '14:00', 'hora_fin' => '20:00',
        ]);

        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id, 'fecha' => '2026-10-14', 'hora_inicio' => '15:00',
        ])->assertSessionHasNoErrors();

        $this->actingAs($clienta)->post('/turnos', [
            'combo_id' => $combo->id, 'fecha' => '2026-10-14', 'hora_inicio' => '16:00',
        ])->assertSessionHasErrors('hora_inicio');

        $this->assertSame(1, Turno::count());
    }

    /**
     * @param  array<Servicio>  $servicios
     */
    private function crearCombo(array $servicios): Combo
    {
        $administradora = Usuario::factory()->administradora()->create();
        $combo = Combo::create([
            'nombre' => 'Combo mixto de prueba',
            'precio' => array_sum(array_map(fn ($s) => $s->precio, $servicios)) * 0.8,
            'duracion_minutos' => 120,
            'activo' => true,
            'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync(array_map(fn ($s) => $s->id, $servicios));

        return $combo;
    }

    /**
     * Profesional que ofrece $servicio, con una franja `permite_combo_mixto`
     * para esa categoría el día indicado.
     */
    private function profesionalMixta(string $dia, string $horaInicio, string $horaFin, Servicio $servicio): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach($servicio);

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => $dia,
            'categoria' => $servicio->categoria,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'permite_combo_mixto' => true,
            'solo_combos' => true,
        ]);

        return $profesional;
    }
}
