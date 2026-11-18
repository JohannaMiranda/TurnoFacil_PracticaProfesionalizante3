<?php

namespace Tests\Feature\Turnos;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class TurnoObserverTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cada cambio de estado de un turno queda registrado en el log con el
     * estado anterior, el nuevo y quién lo hizo.
     */
    public function test_registra_el_cambio_de_estado_de_un_turno(): void
    {
        $administradora = Usuario::factory()->administradora()->create();
        $turno = Turno::factory()->create(['estado' => EstadoTurno::Pendiente]);

        Log::spy();

        $this->actingAs($administradora);
        $turno->update(['estado' => EstadoTurno::Confirmado]);

        Log::shouldHaveReceived('info')
            ->once()
            ->with('Cambio de estado de turno', [
                'turno_id' => $turno->id,
                'clienta_id' => $turno->clienta_id,
                'profesional_id' => $turno->profesional_id,
                'estado_anterior' => 'pendiente',
                'estado_nuevo' => 'confirmado',
                'usuario_id' => $administradora->id,
            ]);
    }

    /**
     * Un cambio que no toca el estado (por ejemplo, el horario) no se registra.
     */
    public function test_no_registra_cambios_que_no_son_de_estado(): void
    {
        $turno = Turno::factory()->create();

        Log::spy();

        $turno->update(['direccion' => 'Calle 123']);

        Log::shouldNotHaveReceived('info');
    }

    /**
     * Al cancelar desde la pantalla de la clienta, el Observer deja el registro.
     */
    public function test_cancelar_un_turno_desde_el_controlador_dispara_el_observer(): void
    {
        $clienta = Usuario::factory()->create();
        $turno = Turno::factory()->create([
            'clienta_id' => $clienta->id,
            'fecha' => now()->addDays(10)->toDateString(),
        ]);

        Log::spy();

        $this->actingAs($clienta)->put("/turnos/{$turno->id}/cancelar")->assertSessionHasNoErrors();

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $mensaje, array $contexto) => $mensaje === 'Cambio de estado de turno'
                && $contexto['estado_nuevo'] === 'cancelado'
                && $contexto['usuario_id'] === $clienta->id);
    }
}
