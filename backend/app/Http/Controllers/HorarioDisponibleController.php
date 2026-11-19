<?php

namespace App\Http\Controllers;

use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HorarioDisponibleController extends Controller
{
    /**
     * Muestra los horarios libres para reservar un servicio en una fecha,
     * para la profesional elegida o, si no se elige ninguna ("cualquiera
     * disponible"), la unión de los horarios libres de todas las que
     * ofrecen ese servicio (RF-09, RF-R01 a RF-R03).
     */
    public function index(Request $request, Servicio $servicio): Response
    {
        abort_unless($servicio->activo, 404);

        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'profesional_id' => ['nullable', Rule::exists('usuarios', 'id')],
        ]);

        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();

        // Solo profesionales activas que ofrecen este servicio (RF-R02).
        $profesionalesElegibles = $servicio->profesionales()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['usuarios.id', 'nombre', 'apellido']);

        $profesionalId = $validated['profesional_id'] ?? null;
        $profesionalElegida = $profesionalId
            ? $profesionalesElegibles->firstWhere('id', $profesionalId)
            : null;

        $horarios = $profesionalElegida
            ? Turno::horariosLibres($servicio, $fecha, profesional: $profesionalElegida)
            : $this->horariosDeCualquieraDisponible($servicio, $fecha, $profesionalesElegibles);

        return Inertia::render('Reserva/Horarios', [
            // 'duracion_minutos' expone duracion_max: ver nota en TurnoController.
            'servicio' => ['id' => $servicio->id, 'nombre' => $servicio->nombre, 'duracion_minutos' => $servicio->duracion_max, 'precio' => $servicio->precio],
            'fecha' => $validated['fecha'],
            'profesionales' => $profesionalesElegibles,
            'profesionalId' => $profesionalId,
            'adicionalesDisponibles' => Servicio::where('activo', true)
                ->where('es_adicional', true)
                ->where('categoria', $servicio->categoria)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'duracion_max', 'precio']),
            'horarios' => $horarios,
            'recargoServicioAjeno' => config('turnofacil.recargo_servicio_ajeno'),
        ]);
    }

    /**
     * "Cualquiera disponible" (RF-R02): un horario se ofrece si al menos una
     * de las profesionales elegibles lo tiene libre.
     *
     * @param  Collection<int, Usuario>  $profesionalesElegibles
     * @return list<string>
     */
    private function horariosDeCualquieraDisponible(Servicio $servicio, Carbon $fecha, $profesionalesElegibles): array
    {
        return $profesionalesElegibles
            ->flatMap(fn (Usuario $profesional) => Turno::horariosLibres($servicio, $fecha, profesional: $profesional))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Muestra los horarios libres para reservar un combo en una fecha, para
     * la profesional elegida o "cualquiera disponible" entre las que ofrecen
     * **todos** los servicios del combo (RF-C04).
     */
    public function combo(Request $request, Combo $combo): Response
    {
        abort_unless($combo->activo, 404);

        $validated = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'profesional_id' => ['nullable', Rule::exists('usuarios', 'id')],
        ]);

        $fecha = Carbon::createFromFormat('Y-m-d', $validated['fecha'])->startOfDay();
        $combo->loadMissing('servicios');

        if ($combo->esMixto()) {
            return $this->comboMixto($combo, $fecha, $validated);
        }

        // Solo profesionales activas que ofrecen TODOS los servicios del combo (RF-C04).
        $profesionalesElegibles = $combo->candidatasPorCategoria()->sole()->sortBy('nombre')->values();

        $profesionalId = $validated['profesional_id'] ?? null;
        $profesionalElegida = $profesionalId
            ? $profesionalesElegibles->firstWhere('id', $profesionalId)
            : null;

        $horarios = $profesionalElegida
            ? Turno::horariosLibresParaCombo($combo, $fecha, $profesionalElegida)
            : $profesionalesElegibles
                ->flatMap(fn (Usuario $profesional) => Turno::horariosLibresParaCombo($combo, $fecha, $profesional))
                ->unique()->sort()->values()->all();

        return Inertia::render('Reserva/HorariosCombo', [
            'combo' => ['id' => $combo->id, 'nombre' => $combo->nombre, 'precio' => $combo->precio, 'duracion_minutos' => $combo->duracion_minutos],
            'fecha' => $validated['fecha'],
            'profesionales' => $profesionalesElegibles->map(fn (Usuario $p) => ['id' => $p->id, 'nombre' => $p->nombre, 'apellido' => $p->apellido])->values(),
            'profesionalId' => $profesionalId,
            'mixto' => false,
            'horarios' => $horarios,
        ]);
    }

    /**
     * Horarios libres de un combo mixto (RF-C06): la unión, sobre todos los
     * pares posibles de profesionales (una por categoría), de los horarios
     * en que ambas de ese par están libres a la vez. No hay selector de
     * profesional — el sistema asigna la pareja al reservar.
     *
     * @param  array<string, mixed>  $validated
     */
    private function comboMixto(Combo $combo, Carbon $fecha, array $validated): Response
    {
        [$candidatasA, $candidatasB] = $combo->candidatasPorCategoria()->values()->all();

        $horarios = collect();

        foreach ($candidatasA as $profesionalA) {
            foreach ($candidatasB as $profesionalB) {
                if ($profesionalA->id === $profesionalB->id) {
                    continue;
                }

                $horarios = $horarios->merge(Turno::horariosLibresParaComboMixto($combo, $fecha, $profesionalA, $profesionalB));
            }
        }

        return Inertia::render('Reserva/HorariosCombo', [
            'combo' => ['id' => $combo->id, 'nombre' => $combo->nombre, 'precio' => $combo->precio, 'duracion_minutos' => $combo->duracion_minutos],
            'fecha' => $validated['fecha'],
            'profesionales' => [],
            'profesionalId' => null,
            'mixto' => true,
            'horarios' => $horarios->unique()->sort()->values()->all(),
        ]);
    }
}
