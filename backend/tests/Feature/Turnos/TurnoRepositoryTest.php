<?php

namespace Tests\Feature\Turnos;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use App\Models\Usuario;
use App\Repositories\EloquentTurnoRepository;
use App\Repositories\TurnoRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TurnoRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TurnoRepositoryInterface $repositorio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repositorio = app(TurnoRepositoryInterface::class);
    }

    public function test_el_contenedor_resuelve_la_implementacion_eloquent(): void
    {
        $this->assertInstanceOf(EloquentTurnoRepository::class, $this->repositorio);
    }

    public function test_crea_y_busca_un_turno(): void
    {
        $datos = Turno::factory()->make(['fecha' => '2026-10-12'])->getAttributes();

        $turno = $this->repositorio->crear($datos);

        $this->assertTrue($this->repositorio->buscar($turno->id)->is($turno));
        $this->assertNull($this->repositorio->buscar(999999));
    }

    public function test_cambia_el_estado_de_un_turno(): void
    {
        $turno = Turno::factory()->create();

        $this->repositorio->cambiarEstado($turno, EstadoTurno::Confirmado);

        $this->assertSame(EstadoTurno::Confirmado, $turno->fresh()->estado);
    }

    public function test_detecta_la_superposicion_de_horarios_de_una_profesional(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $existente = Turno::factory()->create([
            'profesional_id' => $profesional->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
            'hora_fin' => '11:00',
        ]);
        $fecha = Carbon::parse('2026-10-12');

        $this->assertTrue($this->repositorio->haySuperposicion($profesional, $fecha, '10:30', '11:30'));
        $this->assertTrue($this->repositorio->haySuperposicion($profesional, $fecha, '09:30', '10:30'));
        $this->assertFalse($this->repositorio->haySuperposicion($profesional, $fecha, '11:00', '12:00'));
        $this->assertFalse($this->repositorio->haySuperposicion($profesional, $fecha, '09:00', '10:00'));
        $this->assertFalse($this->repositorio->haySuperposicion($profesional, Carbon::parse('2026-10-13'), '10:00', '11:00'));
        $this->assertFalse($this->repositorio->haySuperposicion($profesional, $fecha, '10:00', '11:00', excluido: $existente));
    }

    public function test_un_turno_cancelado_no_cuenta_como_superposicion(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        Turno::factory()->create([
            'profesional_id' => $profesional->id,
            'fecha' => '2026-10-12',
            'hora_inicio' => '10:00',
            'hora_fin' => '11:00',
            'estado' => EstadoTurno::Cancelado,
        ]);

        $this->assertFalse($this->repositorio->haySuperposicion($profesional, Carbon::parse('2026-10-12'), '10:00', '11:00'));
    }

    public function test_lista_los_turnos_de_la_profesional_dentro_del_rango(): void
    {
        $profesional = Usuario::factory()->profesional()->create();
        $dentro = Turno::factory()->create(['profesional_id' => $profesional->id, 'fecha' => '2026-10-12']);
        Turno::factory()->create(['profesional_id' => $profesional->id, 'fecha' => '2026-10-30']);
        Turno::factory()->create(['fecha' => '2026-10-12']);

        $turnos = $this->repositorio->listarPorProfesional($profesional, Carbon::parse('2026-10-10'), Carbon::parse('2026-10-16'));

        $this->assertCount(1, $turnos);
        $this->assertTrue($turnos->first()->is($dentro));
    }

    public function test_lista_los_turnos_de_la_clienta_del_mas_reciente_al_mas_antiguo(): void
    {
        $clienta = Usuario::factory()->create();
        $antiguo = Turno::factory()->create(['clienta_id' => $clienta->id, 'fecha' => '2026-10-01']);
        $reciente = Turno::factory()->create(['clienta_id' => $clienta->id, 'fecha' => '2026-10-20']);
        Turno::factory()->create(['fecha' => '2026-10-10']);

        $turnos = $this->repositorio->listarPorClienta($clienta);

        $this->assertSame([$reciente->id, $antiguo->id], $turnos->pluck('id')->all());
    }
}
