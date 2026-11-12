<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Models\Usuario;
use Inertia\Inertia;
use Inertia\Response;

class ClientaController extends Controller
{
    /**
     * Listado de clientas registradas, para que la administradora acceda al
     * historial de turnos de cada una (RF-15).
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Clientas/Index', [
            'clientas' => Usuario::where('rol', Rol::Clienta)
                ->orderBy('nombre')
                ->orderBy('apellido')
                ->get(['id', 'nombre', 'apellido', 'email']),
        ]);
    }

    /**
     * Historial completo de turnos de una clienta, en cualquier estado y del
     * más reciente al más antiguo (RF-15).
     */
    public function show(Usuario $clienta): Response
    {
        abort_unless($clienta->rol === Rol::Clienta, 404);

        $turnos = $clienta->turnos()
            ->with(['servicio:id,nombre', 'combo:id,nombre'])
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get()
            ->map(fn ($turno) => [
                'id' => $turno->id,
                'servicio' => $turno->nombreParaMostrar(),
                'fecha' => $turno->fecha->toDateString(),
                'hora_inicio' => substr($turno->hora_inicio, 0, 5),
                'estado' => $turno->estado->value,
            ])
            ->values();

        return Inertia::render('Admin/Clientas/Historial', [
            'clienta' => $clienta->only(['id', 'nombre', 'apellido', 'email']),
            'turnos' => $turnos,
        ]);
    }
}
