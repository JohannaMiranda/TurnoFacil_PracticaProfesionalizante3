<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use App\Models\Turno;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class HorarioDisponibleController extends Controller
{
    /**
     * Muestra los horarios libres para reservar un servicio en una fecha (RF-09).
     */
    public function index(Request $request, Servicio $servicio): Response
    {
        abort_unless($servicio->activo, 404);

        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        return Inertia::render('Reserva/Horarios', [
            // 'duracion_minutos' expone duracion_max, ver nota en TurnoController.
            'servicio' => [
                'id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'duracion_minutos' => $servicio->duracion_max,
                'precio' => $servicio->precio,
            ],
            'fecha' => $validated['fecha'],
            'horarios' => Turno::horariosLibres($servicio, $fecha),
        ]);
    }
}
