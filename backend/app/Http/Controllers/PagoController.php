<?php

namespace App\Http\Controllers;

use App\Models\Turno;
use App\Services\MercadoPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PagoController extends Controller
{
    public function __construct(private MercadoPagoService $mercadoPago) {}

    /**
     * Lleva a la clienta al checkout de Mercado Pago para pagar su turno (opcional).
     */
    public function pagar(Turno $turno): Response|RedirectResponse
    {
        Gate::authorize('gestionar', $turno);

        if (! $this->mercadoPago->habilitado() || ! $turno->puedePagarseOnline()) {
            return back()->with('error', 'Este turno no se puede pagar online.');
        }

        try {
            return Inertia::location($this->mercadoPago->crearPreferencia($turno));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'No pudimos iniciar el pago. Probá de nuevo en unos minutos.');
        }
    }

    /**
     * Aviso de Mercado Pago (sin sesión ni CSRF): el pago se verifica contra su API.
     */
    public function webhook(Request $request): JsonResponse
    {
        $tipo = $request->input('type', $request->input('topic'));
        $id = $request->input('data.id', $request->input('id'));

        if ($tipo === 'payment' && is_scalar($id) && preg_match('/^\d+$/', (string) $id)) {
            try {
                $this->mercadoPago->registrarPago((string) $id);
            } catch (Throwable $e) {
                Log::warning('Webhook de Mercado Pago fallido: '.$e->getMessage());

                return response()->json(['ok' => false], 500); // Mercado Pago reintenta
            }
        }

        return response()->json(['ok' => true]);
    }
}
