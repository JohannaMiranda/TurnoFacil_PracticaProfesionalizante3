<?php

namespace Tests\Feature\Turnos;

use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicioAjenoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $clienta;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 05/10/2026, 10:00 hs: fija el "ahora" para las reglas de horario pasado.
        Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00'));

        $this->clienta = Usuario::factory()->create();
        $this->servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60, 'precio' => 20000]);

        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach($this->servicio);

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => 'lunes',
            'categoria' => $this->servicio->categoria,
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * RF-R05: marcar servicio ajeno suma el recargo fijo configurado.
     */
    public function test_marcar_servicio_ajeno_suma_el_recargo_fijo(): void
    {
        $this->reservar(['servicio_ajeno' => true])->assertSessionHasNoErrors();

        $turno = Turno::firstOrFail();
        $this->assertTrue($turno->servicio_ajeno);
        $this->assertSame('4000.00', $turno->recargo_servicio_ajeno);
        $this->assertSame('24000.00', $turno->precio_total);
    }

    /**
     * RF-R05: la clienta no puede elegir el monto del recargo; si lo envía, se ignora.
     */
    public function test_la_clienta_no_puede_cambiar_el_monto_del_recargo(): void
    {
        $this->reservar(['servicio_ajeno' => true, 'recargo_servicio_ajeno' => 0])->assertSessionHasNoErrors();

        $turno = Turno::firstOrFail();
        $this->assertSame('4000.00', $turno->recargo_servicio_ajeno);
        $this->assertSame('24000.00', $turno->precio_total);
    }

    /**
     * RF-R05: sin servicio ajeno no hay recargo, aunque se envíe un monto.
     */
    public function test_sin_servicio_ajeno_no_hay_recargo(): void
    {
        $this->reservar(['recargo_servicio_ajeno' => 5000])->assertSessionHasNoErrors();

        $turno = Turno::firstOrFail();
        $this->assertFalse($turno->servicio_ajeno);
        $this->assertNull($turno->recargo_servicio_ajeno);
        $this->assertSame('20000.00', $turno->precio_total);
    }

    /**
     * RF-R05: un retiro de un trabajo hecho por otra profesional u otro
     * salón suma el precio del servicio de retiro más el recargo; si el
     * trabajo es del propio salón, solo se cobra el retiro.
     */
    public function test_un_retiro_de_otro_salon_suma_el_retiro_y_el_recargo(): void
    {
        $this->servicio->update(['nombre' => 'Retirado de soft gel', 'precio' => 4000, 'duracion_min' => 30, 'duracion_max' => 30]);

        $this->reservar(['servicio_ajeno' => true])->assertSessionHasNoErrors();
        $this->reservar(['hora_inicio' => '11:00'])->assertSessionHasNoErrors();

        [$deOtroSalon, $propio] = Turno::orderBy('hora_inicio')->get();
        $this->assertSame('8000.00', $deOtroSalon->precio_total);
        $this->assertSame('4000.00', $propio->precio_total);
    }

    /**
     * RF-R05: el monto se toma de la configuración del negocio.
     */
    public function test_el_recargo_usa_el_monto_configurado(): void
    {
        config(['turnofacil.recargo_servicio_ajeno' => 5500]);

        $this->reservar(['servicio_ajeno' => true])->assertSessionHasNoErrors();

        $this->assertSame('25500.00', Turno::firstOrFail()->precio_total);
    }

    /**
     * RF-R05: la pantalla de horarios informa el recargo vigente.
     */
    public function test_los_horarios_informan_el_recargo_vigente(): void
    {
        $response = $this->actingAs($this->clienta)
            ->get("/reservar/{$this->servicio->id}/horarios?fecha=2026-10-12");

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Reserva/Horarios')
            ->where('recargoServicioAjeno', 4000)
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function reservar(array $datos): TestResponse
    {
        return $this->actingAs($this->clienta)->post('/turnos', [
            'servicio_id' => $this->servicio->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
            ...$datos,
        ]);
    }
}
