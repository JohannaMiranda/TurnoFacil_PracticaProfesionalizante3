<?php

namespace App\Http\Controllers;

use App\Models\Mensaje;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MensajeController extends Controller
{
    /**
     * Historial completo del chat interno, del más antiguo al más reciente
     * (RF-CH01). Marca el momento en que esta usuaria lo vio, para que el
     * indicador de no leídos se reinicie (RF-CH02).
     */
    public function index(Request $request): Response
    {
        $mensajes = Mensaje::with('autor:id,nombre,apellido,rol')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Mensaje $mensaje) => $this->presentar($mensaje));

        $request->user()->update(['chat_visto_en' => now()]);

        return Inertia::render('Chat/Index', [
            'mensajes' => $mensajes,
        ]);
    }

    /**
     * Agrega un mensaje nuevo al chat interno (RF-CH01). No modifica precios
     * ni combos directamente — la administradora los carga a mano después
     * de acordarlos por este chat.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'texto' => ['required', 'string', 'max:2000'],
        ]);

        $request->user()->mensajes()->create($validated);
        $request->user()->update(['chat_visto_en' => now()]);

        return redirect()->route('chat.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function presentar(Mensaje $mensaje): array
    {
        return [
            'id' => $mensaje->id,
            'autor' => [
                'nombre' => $mensaje->autor->nombre,
                'apellido' => $mensaje->autor->apellido,
                'rol' => $mensaje->autor->rol->value,
            ],
            'texto' => $mensaje->texto,
            'fecha' => $mensaje->created_at->toDateString(),
            'hora' => $mensaje->created_at->format('H:i'),
        ];
    }
}
