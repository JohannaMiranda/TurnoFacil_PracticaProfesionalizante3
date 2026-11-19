<?php

namespace App\Services;

use App\Models\Turno;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cobro opcional de un turno con Checkout Pro de Mercado Pago.
 */
class MercadoPagoService
{
    private const URL = 'https://api.mercadopago.com';

    public function habilitado(): bool
    {
        return filled(config('services.mercadopago.access_token'));
    }

    /**
     * Crea la preferencia de pago del turno y devuelve la URL del checkout.
     */
    public function crearPreferencia(Turno $turno): string
    {
        $volver = route('turnos.historial');
        $publico = str_starts_with($volver, 'https://');

        $datos = [
            'items' => [[
                'title' => 'Turno: '.$turno->nombreParaMostrar(),
                'quantity' => 1,
                'currency_id' => 'ARS',
                'unit_price' => (float) $turno->precio_total,
            ]],
            'external_reference' => (string) $turno->id,
            'back_urls' => ['success' => $volver, 'failure' => $volver, 'pending' => $volver],
        ];

        // Mercado Pago rechaza auto_return y notification_url con URLs no
        // públicas (http://localhost o IP sin HTTPS).
        if ($publico) {
            $datos['auto_return'] = 'approved';
            $datos['notification_url'] = route('mercadopago.webhook');
        }

        $json = $this->cliente()->post('/checkout/preferences', $datos)->throw()->json();

        $url = $json[config('services.mercadopago.sandbox') ? 'sandbox_init_point' : 'init_point'] ?? null;

        if (! $url) {
            throw new RuntimeException('Mercado Pago no devolvió la URL de pago.');
        }

        return $url;
    }

    /**
     * Consulta el pago a Mercado Pago (no se confía en lo que llega al webhook)
     * y, si está aprobado, marca el turno como pagado. Devuelve si se marcó.
     */
    public function registrarPago(string $paymentId): bool
    {
        $pago = $this->cliente()->get("/v1/payments/{$paymentId}")->throw()->json();

        if (($pago['status'] ?? null) !== 'approved') {
            return false;
        }

        $turno = Turno::find($pago['external_reference'] ?? null);

        if (! $turno) {
            return false;
        }

        if ($turno->pagado_en === null) {
            $turno->forceFill(['pagado_en' => now(), 'mp_payment_id' => $paymentId])->save();
        }

        return true;
    }

    private function cliente(): PendingRequest
    {
        return Http::baseUrl(self::URL)
            ->withToken((string) config('services.mercadopago.access_token'))
            ->acceptJson()
            ->timeout(15);
    }
}
