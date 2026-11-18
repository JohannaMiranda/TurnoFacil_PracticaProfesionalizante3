<?php

namespace Tests\Feature;

use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * La aplicación trabaja en hora argentina: "hoy" y los horarios ya pasados
 * se calculan con la hora del negocio, no con UTC (3 horas adelantada).
 * Cada test fija un instante en UTC y verifica cómo se lee en Argentina.
 */
class ZonaHorariaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_la_aplicacion_usa_la_hora_argentina(): void
    {
        $this->assertSame('America/Argentina/Buenos_Aires', config('app.timezone'));
        $this->assertSame('America/Argentina/Buenos_Aires', date_default_timezone_get());
    }

    /**
     * Martes 17/11 a las 10:00 en Argentina (13:00 UTC): siguen libres los
     * inicios de 10:30 y 11:00. Leído en UTC ya serían las 13:00 y no
     * quedaría ninguno.
     */
    public function test_los_horarios_pasados_de_hoy_se_calculan_en_hora_argentina(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-17 13:00', 'UTC'));
        $servicio = $this->servicioConFranja('martes', '08:00', '12:00');

        $this->actingAs(Usuario::factory()->create())
            ->get("/reservar/{$servicio->id}/horarios?fecha=2026-11-17")
            ->assertInertia(fn (Assert $page) => $page->where('horarios', ['10:30', '11:00']));
    }

    /**
     * Martes 17/11 a las 22:30 en Argentina (01:30 del 18/11 en UTC): para
     * el negocio todavía es el 17, así que se puede consultar ese día.
     */
    public function test_hoy_es_el_dia_argentino_aunque_en_utc_ya_sea_manana(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 01:30', 'UTC'));
        $servicio = $this->servicioConFranja('martes', '08:00', '12:00');

        $this->actingAs(Usuario::factory()->create())
            ->get("/reservar/{$servicio->id}/horarios?fecha=2026-11-17")
            ->assertSessionHasNoErrors()
            ->assertInertia(fn (Assert $page) => $page
                ->where('fecha', '2026-11-17')
                ->where('horarios', []));
    }

    public function test_la_fecha_compartida_con_el_frontend_es_la_argentina(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 01:30', 'UTC'));

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('fechaEfectiva.hoy', '2026-11-17')
            ->where('fechaEfectiva.ahora', '2026-11-17T22:30:00-03:00'));
    }

    private function servicioConFranja(string $dia, string $horaInicio, string $horaFin): Servicio
    {
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach($servicio);

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => $dia,
            'categoria' => $servicio->categoria,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
        ]);

        return $servicio;
    }
}
