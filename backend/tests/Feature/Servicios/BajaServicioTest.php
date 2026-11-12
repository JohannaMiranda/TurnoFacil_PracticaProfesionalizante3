<?php

namespace Tests\Feature\Servicios;

use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BajaServicioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RF-06: la administradora da de baja lógica un servicio.
     */
    public function test_una_administradora_da_de_baja_un_servicio(): void
    {
        $servicio = Servicio::factory()->create();
        $administradora = Usuario::factory()->administradora()->create();

        $response = $this->actingAs($administradora)->delete("/servicios/{$servicio->id}");

        $response->assertRedirect(route('admin.servicios.index'));
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'activo' => false]);
    }

    /**
     * RF-06: un servicio dado de baja no aparece en el catálogo de servicios activos.
     */
    public function test_un_servicio_dado_de_baja_no_aparece_entre_los_activos(): void
    {
        $servicio = Servicio::factory()->create();
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->delete("/servicios/{$servicio->id}");

        $this->assertFalse(Servicio::where('activo', true)->whereKey($servicio->id)->exists());
    }

    /**
     * RF-06: un servicio dado de baja sigue visible en el historial de turnos que lo usaron.
     */
    public function test_un_servicio_dado_de_baja_sigue_visible_en_el_historial_de_turnos(): void
    {
        $servicio = Servicio::factory()->create(['nombre' => 'Esmaltado tradicional']);
        $turno = Turno::factory()->create(['servicio_id' => $servicio->id]);
        $administradora = Usuario::factory()->administradora()->create();

        $this->actingAs($administradora)->delete("/servicios/{$servicio->id}");

        $this->assertSame('Esmaltado tradicional', $turno->fresh()->servicio->nombre);
    }

    /**
     * RF-06: no se permite la baja física de un servicio con turnos asociados.
     */
    public function test_no_se_permite_la_baja_fisica_de_un_servicio_con_turnos_asociados(): void
    {
        $servicio = Servicio::factory()->create();
        Turno::factory()->create(['servicio_id' => $servicio->id]);

        $this->expectException(QueryException::class);

        $servicio->delete();
    }

    /**
     * RF-06: una clienta no puede dar de baja servicios.
     */
    public function test_una_clienta_no_puede_dar_de_baja_un_servicio(): void
    {
        $servicio = Servicio::factory()->create();
        $clienta = Usuario::factory()->create();

        $response = $this->actingAs($clienta)->delete("/servicios/{$servicio->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'activo' => true]);
    }

    /**
     * RF-06: una usuaria no autenticada es redirigida al login.
     */
    public function test_una_usuaria_no_autenticada_es_redirigida_al_login(): void
    {
        $servicio = Servicio::factory()->create();

        $response = $this->delete("/servicios/{$servicio->id}");

        $response->assertRedirect(route('login'));
    }
}
