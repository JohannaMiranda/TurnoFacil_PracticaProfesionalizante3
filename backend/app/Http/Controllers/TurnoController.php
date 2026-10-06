<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTurno;
use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TurnoController extends Controller
{
    /**
     * Reserva un turno pendiente para la clienta autenticada (RF-10).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'servicio_id' => ['required', Rule::exists('servicios', 'id')->where('activo', true)],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ]);

        $servicio = Servicio::findOrFail($validated['servicio_id']);
        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        DB::transaction(function () use ($request, $servicio, $fecha, $validated) {
            // Bloqueo de la agenda de la administradora: serializa las reservas
            // concurrentes, de modo que la verificación y el alta se hagan de a una.
            Usuario::where('rol', Rol::Administradora->value)->lockForUpdate()->get('id');

            if (! in_array($validated['hora_inicio'], Turno::horariosLibres($servicio, $fecha), true)) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $inicio = $fecha->copy()->setTimeFromTimeString($validated['hora_inicio']);

            Turno::create([
                'clienta_id' => $request->user()->id,
                'servicio_id' => $servicio->id,
                'fecha' => $fecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($servicio->duracion_minutos)->format('H:i'),
                'precio_servicio' => $servicio->precio,
                'estado' => EstadoTurno::Pendiente,
            ]);
        });

        return redirect()
            ->route('reserva.horarios', ['servicio' => $servicio->id, 'fecha' => $fecha->toDateString()])
            ->with('exito', "Turno reservado a las {$validated['hora_inicio']} hs. Queda pendiente de confirmación.");
    }
}
