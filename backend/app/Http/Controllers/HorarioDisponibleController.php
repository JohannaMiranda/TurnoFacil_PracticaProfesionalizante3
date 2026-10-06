<?php

namespace App\Http\Controllers;

use App\Enums\DiaSemana;
use App\Enums\EstadoTurno;
use App\Models\Disponibilidad;
use App\Models\Servicio;
use App\Models\Turno;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HorarioDisponibleController extends Controller
{
    /**
     * Separación, en minutos, entre los inicios de turno ofrecidos a la clienta.
     */
    private const PASO_MINUTOS = 30;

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
            'servicio' => $servicio->only(['id', 'nombre', 'duracion_minutos', 'precio']),
            'fecha' => $validated['fecha'],
            'horarios' => $this->horariosLibres($servicio, $fecha),
        ]);
    }

    /**
     * Inicios de turno que caben completos en una franja de atención del día
     * y no se superponen con un turno vigente (pendiente o confirmado).
     *
     * @return list<string>
     */
    private function horariosLibres(Servicio $servicio, Carbon $fecha): array
    {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];
        $duracion = $servicio->duracion_minutos;

        $franjas = Disponibilidad::where('dia_semana', $dia)->get(['hora_inicio', 'hora_fin']);

        $turnosVigentes = Turno::whereDate('fecha', $fecha->toDateString())
            ->whereIn('estado', [EstadoTurno::Pendiente, EstadoTurno::Confirmado])
            ->get(['hora_inicio', 'hora_fin']);

        $minutoActual = $fecha->isToday() ? now()->hour * 60 + now()->minute : -1;

        $horarios = [];

        foreach ($franjas as $franja) {
            $finFranja = $this->aMinutos($franja->hora_fin);

            for ($inicio = $this->aMinutos($franja->hora_inicio); $inicio + $duracion <= $finFranja; $inicio += self::PASO_MINUTOS) {
                if ($inicio <= $minutoActual || $this->superponeConTurno($inicio, $inicio + $duracion, $turnosVigentes)) {
                    continue;
                }

                $horarios[$inicio] = $this->desdeMinutos($inicio);
            }
        }

        ksort($horarios);

        return array_values($horarios);
    }

    private function superponeConTurno(int $inicio, int $fin, Collection $turnos): bool
    {
        return $turnos->contains(fn (Turno $turno) => $inicio < $this->aMinutos($turno->hora_fin)
            && $fin > $this->aMinutos($turno->hora_inicio));
    }

    /**
     * Convierte "HH:MM" o "HH:MM:SS" a minutos desde la medianoche.
     */
    private function aMinutos(string $hora): int
    {
        [$horas, $minutos] = explode(':', $hora);

        return (int) $horas * 60 + (int) $minutos;
    }

    private function desdeMinutos(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }
}
