<?php

namespace Tests\Feature;

use App\Enums\EstadoTurno;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PagoMercadoPagoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.mercadopago.access_token' => 'TEST-token',
            'services.mercadopago.sandbox' => true,
        ]);
    }

    public function test_pagar_crea_la_preferencia_y_redirige_al_checkout_de_prueba(): void
    {
        Http::fake([
            'api.mercadopago.com/checkout/preferences' => Http::response([
                'init_point' => 'https://mp.test/real',
                'sandbox_init_point' => 'https://mp.test/sandbox',
            ]),
        ]);
        $clienta = Usuario::factory()->create();
        $turno = Turno::factory()->create(['clienta_id' => $clienta->id, 'precio_total' => 18000]);

        $this->actingAs($clienta)
            ->post("/turnos/{$turno->id}/pagar")
            ->assertRedirect('https://mp.test/sandbox');

        Http::assertSent(fn ($request) => $request['external_reference'] === (string) $turno->id
            && $request['items'][0]['unit_price'] === 18000.0
            && $request->hasHeader('Authorization', 'Bearer TEST-token'));
    }

    public function test_no_se_puede_pagar_el_turno_de_otra_clienta(): void
    {
        Http::fake();
        $turno = Turno::factory()->create();

        $this->actingAs(Usuario::factory()->create())
            ->post("/turnos/{$turno->id}/pagar")
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_no_se_puede_pagar_un_turno_cancelado_ni_uno_ya_pagado(): void
    {
        Http::fake();
        $clienta = Usuario::factory()->create();
        $cancelado = Turno::factory()->create(['clienta_id' => $clienta->id, 'estado' => EstadoTurno::Cancelado]);
        $pagado = Turno::factory()->create(['clienta_id' => $clienta->id, 'pagado_en' => now()]);

        $this->actingAs($clienta)->post("/turnos/{$cancelado->id}/pagar")->assertSessionHas('error');
        $this->actingAs($clienta)->post("/turnos/{$pagado->id}/pagar")->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_sin_token_no_se_ofrece_el_pago(): void
    {
        config(['services.mercadopago.access_token' => null]);
        $clienta = Usuario::factory()->create();
        $turno = Turno::factory()->create(['clienta_id' => $clienta->id]);

        $this->actingAs($clienta)->post("/turnos/{$turno->id}/pagar")->assertSessionHas('error');
        $this->actingAs($clienta)->get('/mis-turnos')
            ->assertInertia(fn ($page) => $page->where('turnos.0.puedePagar', false));
    }

    public function test_el_webhook_marca_pagado_solo_si_mercado_pago_confirma_el_pago(): void
    {
        $turno = Turno::factory()->create();
        Http::fake([
            'api.mercadopago.com/v1/payments/111' => Http::response(['status' => 'approved', 'external_reference' => (string) $turno->id]),
        ]);

        $this->postJson('/webhooks/mercadopago', ['type' => 'payment', 'data' => ['id' => '111']])
            ->assertOk();

        $turno->refresh();
        $this->assertNotNull($turno->pagado_en);
        $this->assertSame('111', $turno->mp_payment_id);
    }

    public function test_el_webhook_ignora_pagos_no_aprobados_y_avisos_falsos(): void
    {
        $turno = Turno::factory()->create();
        Http::fake([
            'api.mercadopago.com/v1/payments/222' => Http::response(['status' => 'pending', 'external_reference' => (string) $turno->id]),
        ]);

        $this->postJson('/webhooks/mercadopago', ['type' => 'payment', 'data' => ['id' => '222']])->assertOk();
        $this->postJson('/webhooks/mercadopago', ['type' => 'payment', 'data' => ['id' => 'abc']])->assertOk();

        $this->assertNull($turno->refresh()->pagado_en);
    }

    public function test_el_webhook_responde_error_si_falla_la_consulta_para_que_mercado_pago_reintente(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response([], 500)]);

        $this->postJson('/webhooks/mercadopago', ['type' => 'payment', 'data' => ['id' => '333']])
            ->assertStatus(500);
    }
}
