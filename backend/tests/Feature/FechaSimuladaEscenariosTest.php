<?php

namespace Tests\Feature;

use App\Models\Combo;
use App\Models\Mensaje;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use App\Support\FechaSimulada;
use Database\Seeders\DisponibilidadSeeder;
use Database\Seeders\ProfesionalSeeder;
use Database\Seeders\ServicioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Escenarios de la presentación con la fecha simulada (SIMULAR_FECHA), sobre
 * el horario real de los seeders: lunes y miércoles son días solo combos; el
 * lunes, además, solo combos mixtos (Cynthia/Lelia + Doris).
 */
class FechaSimuladaEscenariosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $clienta;

    private Combo $comboUnas;

    private Combo $comboMixto;

    private Servicio $semipermanente;

    protected function setUp(): void
    {
        parent::setUp();

        // Hora "real": miércoles 11/11/2026, 07:00 en Argentina.
        Carbon::setTestNow(Carbon::parse('2026-11-11 07:00', FechaSimulada::ZONA));

        config(['app.simular_fecha' => true]);
        foreach (['cynthia', 'doris', 'lelia'] as $clave) {
            config([
                "services.profesionales.{$clave}.email" => "{$clave}@example.com",
                "services.profesionales.{$clave}.password" => 'secreto123',
            ]);
        }
        $this->seed([ProfesionalSeeder::class, ServicioSeeder::class, DisponibilidadSeeder::class]);

        $administradora = Usuario::factory()->administradora()->create();
        $this->semipermanente = Servicio::where('nombre', 'Semipermanente')->sole();
        $retirado = Servicio::where('nombre', 'Retirado de semipermanente')->sole();
        $lifting = Servicio::where('nombre', 'Lifting de pestañas')->sole();

        $this->comboUnas = $this->combo('Combo uñas', [$this->semipermanente, $retirado], $administradora);
        $this->comboMixto = $this->combo('Combo uñas y pestañas', [$this->semipermanente, $lifting], $administradora);

        $this->clienta = Usuario::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_un_lunes_simulado_habilita_los_combos_mixtos_y_bloquea_los_servicios_sueltos(): void
    {
        $this->simular('2026-11-16', '07:00');

        $this->horariosDelCombo($this->comboMixto, '2026-11-16')
            ->assertInertia(fn (Assert $page) => $page
                ->where('mixto', true)
                ->where('horarios', fn ($horarios) => collect($horarios)->contains('08:00') && collect($horarios)->contains('14:00')));

        $this->horariosDelServicio($this->semipermanente, '2026-11-16')
            ->assertInertia(fn (Assert $page) => $page->where('horarios', []));

        // El lunes es exclusivo de combos mixtos: el combo de uñas tampoco tiene horarios.
        $this->horariosDelCombo($this->comboUnas, '2026-11-16')
            ->assertInertia(fn (Assert $page) => $page->where('horarios', []));
    }

    public function test_un_miercoles_simulado_habilita_los_combos_de_unas(): void
    {
        $this->simular('2026-11-18', '07:00');

        $this->horariosDelCombo($this->comboUnas, '2026-11-18')
            ->assertInertia(fn (Assert $page) => $page
                ->where('horarios', fn ($horarios) => collect($horarios)->contains('08:00')));

        $this->horariosDelServicio($this->semipermanente, '2026-11-18')
            ->assertInertia(fn (Assert $page) => $page->where('horarios', []));

        $this->horariosDelCombo($this->comboMixto, '2026-11-18')
            ->assertInertia(fn (Assert $page) => $page->where('horarios', []));
    }

    /**
     * La hora simulada se lee en hora argentina: el lunes a las 12:30 ya
     * pasaron todos los inicios de la mañana, y la tarde arranca a las 14:00.
     * Leída en UTC serían las 15:30 y se perderían también los de 14 a 15:30
     * (ver también ZonaHorariaTest).
     */
    public function test_los_horarios_pasados_se_calculan_con_la_hora_simulada(): void
    {
        $this->simular('2026-11-16', '12:30');

        $this->horariosDelCombo($this->comboMixto, '2026-11-16')
            ->assertInertia(fn (Assert $page) => $page
                ->where('horarios.0', '14:00'));
    }

    public function test_no_se_puede_reservar_para_un_dia_anterior_a_la_fecha_simulada(): void
    {
        $this->simular('2026-11-16', '07:00');

        // El 11/11 es "hoy" en la realidad, pero ya pasó en la fecha simulada.
        $this->actingAs($this->clienta)
            ->get("/reservar/combo/{$this->comboUnas->id}/horarios?fecha=2026-11-11")
            ->assertSessionHasErrors('fecha');
    }

    public function test_los_turnos_creados_durante_la_simulacion_usan_la_fecha_simulada(): void
    {
        $this->simular('2026-11-16', '09:15');

        $this->actingAs($this->clienta)->post('/turnos', [
            'combo_id' => $this->comboMixto->id,
            'fecha' => '2026-11-16',
            'hora_inicio' => '14:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-11-16 09:15', Turno::sole()->created_at->format('Y-m-d H:i'));
    }

    public function test_los_mensajes_del_chat_usan_la_fecha_simulada(): void
    {
        $profesional = Usuario::where('email', 'doris@example.com')->sole();
        $this->actingAs($profesional);
        $this->simular('2026-11-16', '09:15');

        $this->post('/chat', ['texto' => 'Hoy el lunes arranco a las 8'])->assertRedirect('/chat');

        $this->assertSame('2026-11-16 09:15', Mensaje::sole()->created_at->format('Y-m-d H:i'));
    }

    private function simular(string $fecha, string $hora): void
    {
        $this->post('/fecha-simulada', ['fecha' => $fecha, 'hora' => $hora])->assertSessionHasNoErrors();
    }

    private function horariosDelCombo(Combo $combo, string $fecha)
    {
        return $this->actingAs($this->clienta)
            ->get("/reservar/combo/{$combo->id}/horarios?fecha={$fecha}")
            ->assertOk();
    }

    private function horariosDelServicio(Servicio $servicio, string $fecha)
    {
        return $this->actingAs($this->clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertOk();
    }

    /**
     * @param  list<Servicio>  $servicios
     */
    private function combo(string $nombre, array $servicios, Usuario $administradora): Combo
    {
        $combo = Combo::create([
            'nombre' => $nombre,
            'precio' => 20000,
            'duracion_minutos' => 120,
            'activo' => true,
            'creado_por' => $administradora->id,
        ]);
        $combo->servicios()->sync(array_map(fn (Servicio $servicio) => $servicio->id, $servicios));

        return $combo;
    }
}
