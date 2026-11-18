<?php

namespace Tests\Feature;

use App\Support\FechaSimulada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Modo de fecha y hora simuladas para la presentación (SIMULAR_FECHA).
 * Carbon::setTestNow() de cada test hace de "hora real".
 */
class FechaSimuladaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Miércoles 11/11/2026, 12:00 en Argentina (15:00 UTC).
        Carbon::setTestNow(Carbon::parse('2026-11-11 12:00', FechaSimulada::ZONA));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_apagado_las_rutas_responden_404(): void
    {
        config(['app.simular_fecha' => false]);

        $this->post('/fecha-simulada', ['fecha' => '2026-11-16', 'hora' => '10:00'])->assertNotFound();
        $this->delete('/fecha-simulada')->assertNotFound();
        $this->assertNull(session(FechaSimulada::CLAVE_SESION));
    }

    public function test_apagado_la_fecha_es_la_real_aunque_la_sesion_tenga_un_offset(): void
    {
        config(['app.simular_fecha' => false]);

        $this->withSession([FechaSimulada::CLAVE_SESION => 5 * 86400])
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('fechaEfectiva.ahora', '2026-11-11T12:00:00-03:00')
                ->where('fechaEfectiva.hoy', '2026-11-11')
                ->where('fechaEfectiva.simulacion', null));
    }

    public function test_encendido_sin_simulacion_muestra_la_fecha_real(): void
    {
        config(['app.simular_fecha' => true]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('fechaEfectiva.ahora', '2026-11-11T12:00:00-03:00')
                ->where('fechaEfectiva.simulacion.simulando', false));
    }

    public function test_ir_a_un_dia_guarda_el_offset_y_la_aplicacion_usa_la_fecha_simulada(): void
    {
        config(['app.simular_fecha' => true]);

        $this->from('/')
            ->post('/fecha-simulada', ['fecha' => '2026-11-16', 'hora' => '10:00'])
            ->assertRedirect('/');

        // Del miércoles 11 a las 12:00 al lunes 16 a las 10:00.
        $this->assertSame(4 * 86400 + 22 * 3600, session(FechaSimulada::CLAVE_SESION));

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('fechaEfectiva.ahora', '2026-11-16T10:00:00-03:00')
                ->where('fechaEfectiva.hoy', '2026-11-16')
                ->where('fechaEfectiva.simulacion.simulando', true));
    }

    public function test_la_hora_avanza_desde_el_momento_simulado(): void
    {
        config(['app.simular_fecha' => true]);

        $this->post('/fecha-simulada', ['fecha' => '2026-11-16', 'hora' => '10:00']);

        Carbon::setTestNow(Carbon::parse('2026-11-11 12:45', FechaSimulada::ZONA));

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('fechaEfectiva.ahora', '2026-11-16T10:45:00-03:00'));
    }

    public function test_volver_a_hoy_real_elimina_el_offset(): void
    {
        config(['app.simular_fecha' => true]);

        $this->post('/fecha-simulada', ['fecha' => '2026-11-16', 'hora' => '10:00']);
        $this->from('/')->delete('/fecha-simulada')->assertRedirect('/');

        $this->assertNull(session(FechaSimulada::CLAVE_SESION));
        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('fechaEfectiva.ahora', '2026-11-11T12:00:00-03:00')
                ->where('fechaEfectiva.simulacion.simulando', false));
    }

    public function test_valida_la_fecha_y_la_hora_en_el_servidor(): void
    {
        config(['app.simular_fecha' => true]);

        foreach ([
            ['fecha' => '2026-02-30', 'hora' => '10:00'],
            ['fecha' => '16/11/2026', 'hora' => '10:00'],
            ['fecha' => '1999-01-01', 'hora' => '10:00'],
            ['fecha' => '2026-11-16', 'hora' => '25:00'],
            ['fecha' => '2026-11-16', 'hora' => '10:00; drop'],
            ['fecha' => '', 'hora' => ''],
        ] as $datos) {
            $this->post('/fecha-simulada', $datos)->assertSessionHasErrors();
        }

        $this->assertNull(session(FechaSimulada::CLAVE_SESION));
    }

    public function test_la_estacion_del_tema_usa_la_fecha_simulada(): void
    {
        config(['app.simular_fecha' => true]);

        $this->get('/')->assertSee('var simulada = null;', false);

        // 15/07: invierno en el hemisferio sur, aunque la fecha real sea de primavera.
        $this->post('/fecha-simulada', ['fecha' => '2026-07-15', 'hora' => '10:00']);

        $this->get('/')->assertSee('var simulada = {"anio":2026,"mes":7,"dia":15};', false);
    }

    public function test_apagado_la_estacion_usa_la_fecha_del_dispositivo(): void
    {
        config(['app.simular_fecha' => false]);

        $this->withSession([FechaSimulada::CLAVE_SESION => -120 * 86400])
            ->get('/')
            ->assertSee('var simulada = null;', false);
    }

    public function test_el_reloj_simulado_no_queda_aplicado_despues_de_la_peticion(): void
    {
        config(['app.simular_fecha' => true]);

        $this->post('/fecha-simulada', ['fecha' => '2026-11-16', 'hora' => '10:00']);
        $this->get('/');

        $this->assertSame('2026-11-11T12:00:00-03:00', now()->setTimezone(FechaSimulada::ZONA)->toIso8601String());
        $this->assertSame(config('app.timezone'), date_default_timezone_get());
    }
}
