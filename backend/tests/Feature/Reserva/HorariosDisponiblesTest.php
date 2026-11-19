<?php

namespace Tests\Feature\Reserva;

use App\Enums\EstadoTurno;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HorariosDisponiblesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-09: se ofrecen los inicios de turno cuyo bloque completo cabe en la franja.
     */
    public function test_ofrece_los_horarios_que_caben_completos_en_la_franja(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $fecha = Carbon::parse('next monday')->toDateString();
        $this->franjaLunes('09:00', '12:00', $servicio);

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/Horarios')
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    /**
     * La pantalla muestra el precio base del servicio junto al de los adicionales.
     */
    public function test_envia_el_precio_del_servicio_para_el_resumen_de_la_reserva(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['precio' => 16000]);
        $fecha = Carbon::parse('next monday')->toDateString();

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertInertia(fn (Assert $page) => $page->where('servicio.precio', '16000.00'));
    }

    /**
     * RF-09: ningún horario ofrecido se superpone con un turno vigente.
     */
    public function test_excluye_los_horarios_que_se_superponen_con_un_turno_vigente(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $fecha = Carbon::parse('next monday')->toDateString();
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        Turno::factory()->create([
            'servicio_id' => $servicio->id,
            'profesional_id' => $profesional->id,
            'fecha' => $fecha,
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => EstadoTurno::Pendiente,
        ]);

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/Horarios')
                ->where('horarios', ['09:00', '10:30', '11:00']));
    }

    /**
     * RF-09: un turno cancelado no bloquea el horario.
     */
    public function test_un_turno_cancelado_no_bloquea_el_horario(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $fecha = Carbon::parse('next monday')->toDateString();
        $profesional = $this->franjaLunes('09:00', '12:00', $servicio);
        Turno::factory()->create([
            'servicio_id' => $servicio->id,
            'profesional_id' => $profesional->id,
            'fecha' => $fecha,
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'estado' => EstadoTurno::Cancelado,
        ]);

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/Horarios')
                ->where('horarios', ['09:00', '09:30', '10:00', '10:30', '11:00']));
    }

    /**
     * RF-09: un día sin franja de atención no ofrece horarios.
     */
    public function test_un_dia_sin_franja_de_atencion_no_ofrece_horarios(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $fecha = Carbon::parse('next tuesday')->toDateString();
        $this->franjaLunes('09:00', '12:00', $servicio);

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/Horarios')
                ->where('horarios', []));
    }

    /**
     * RF-09: no se consultan horarios para fechas pasadas.
     */
    public function test_no_acepta_una_fecha_pasada(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create();
        $fechaPasada = now()->subDay()->toDateString();

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fechaPasada}")
            ->assertSessionHasErrors('fecha');
    }

    /**
     * RF-07/RF-09: un servicio dado de baja no admite consulta de horarios.
     */
    public function test_un_servicio_inactivo_responde_404(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->inactivo()->create();
        $fecha = Carbon::parse('next monday')->toDateString();

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertNotFound();
    }

    /**
     * Ampliación: un día marcado "solo combos" no ofrece horarios para
     * servicios sueltos, aunque la franja de atención exista.
     */
    public function test_un_dia_solo_combos_no_ofrece_horarios_para_servicios_sueltos(): void
    {
        $clienta = Usuario::factory()->create();
        $servicio = Servicio::factory()->create(['duracion_min' => 60, 'duracion_max' => 60]);
        $fecha = Carbon::parse('next monday')->toDateString();
        $this->franjaLunes('09:00', '12:00', $servicio, soloCombos: true);

        $this->actingAs($clienta)
            ->get("/reservar/{$servicio->id}/horarios?fecha={$fecha}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reserva/Horarios')
                ->where('horarios', []));
    }

    private function franjaLunes(string $horaInicio, string $horaFin, Servicio $servicio, bool $soloCombos = false): Usuario
    {
        $profesional = Usuario::factory()->profesional()->create();
        $profesional->serviciosOfrecidos()->attach($servicio);

        Disponibilidad::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => 'lunes',
            'categoria' => $servicio->categoria,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'solo_combos' => $soloCombos,
        ]);

        return $profesional;
    }
}
