<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaServicio;
use App\Enums\DiaSemana;
use App\Enums\Rol;
use App\Models\Disponibilidad;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DisponibilidadController extends Controller
{
    /**
     * Lista las franjas horarias de todas las profesionales, para que la
     * administradora las gestione (RF-08, RF-D01). Las profesionales no
     * cargan sus propios horarios: se los piden a la administradora por el
     * chat interno.
     */
    public function index(): Response
    {
        return Inertia::render('Disponibilidad/Index', [
            'profesionales' => Usuario::profesionales()
                ->where('activo', true)
                ->with('especialidades')
                ->orderBy('nombre')
                ->get()
                ->map(fn (Usuario $profesional) => [
                    'id' => $profesional->id,
                    'nombre' => $profesional->nombre,
                    'apellido' => $profesional->apellido,
                    'especialidades' => $profesional->especialidades->pluck('categoria')->values(),
                ]),
            'franjas' => Disponibilidad::whereHas('profesional', fn ($query) => $query->where('rol', Rol::Profesional))
                ->orderBy('profesional_id')
                ->orderByRaw("case dia_semana
                    when 'lunes' then 1 when 'martes' then 2 when 'miercoles' then 3
                    when 'jueves' then 4 when 'viernes' then 5 when 'sabado' then 6
                    else 7 end")
                ->orderBy('hora_inicio')
                ->get(['id', 'profesional_id', 'dia_semana', 'hora_inicio', 'hora_fin', 'categoria', 'permite_combo_mixto', 'solo_combos']),
        ]);
    }

    /**
     * Da de alta una franja horaria de atención para una profesional, en una
     * de sus categorías (RF-08, RF-D01, RF-D02, RF-D04).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profesional_id' => ['required', Rule::exists('usuarios', 'id')->where('rol', Rol::Profesional->value)->where('activo', true)],
            'categoria' => ['required', Rule::enum(CategoriaServicio::class)],
            'dia_semana' => ['required', Rule::enum(DiaSemana::class)],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'permite_combo_mixto' => ['boolean'],
            'solo_combos' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated) {
            // Bloquea a la profesional: serializa las altas concurrentes de sus
            // franjas, para que la verificación de superposición sea confiable.
            $profesional = Usuario::lockForUpdate()->findOrFail($validated['profesional_id']);

            $this->asegurarFranjaValida($profesional, $validated);

            $profesional->disponibilidades()->create([
                ...$validated,
                'permite_combo_mixto' => $validated['permite_combo_mixto'] ?? false,
                'solo_combos' => $validated['solo_combos'] ?? false,
            ]);
        });

        return redirect()->route('disponibilidad.index');
    }

    /**
     * Edita una franja horaria existente: día, horario, categoría y las
     * marcas de combo mixto y solo combos. La profesional no se puede cambiar
     * (para eso se elimina la franja y se crea otra).
     *
     * Los turnos ya reservados no dependen de la franja: conservan su fecha y hora.
     */
    public function update(Request $request, Disponibilidad $disponibilidad): RedirectResponse
    {
        $validated = $request->validate([
            'categoria' => ['required', Rule::enum(CategoriaServicio::class)],
            'dia_semana' => ['required', Rule::enum(DiaSemana::class)],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'permite_combo_mixto' => ['boolean'],
            'solo_combos' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated, $disponibilidad) {
            $profesional = Usuario::lockForUpdate()->findOrFail($disponibilidad->profesional_id);

            $this->asegurarFranjaValida($profesional, $validated, $disponibilidad);

            $disponibilidad->update([
                ...$validated,
                'permite_combo_mixto' => $validated['permite_combo_mixto'] ?? false,
                'solo_combos' => $validated['solo_combos'] ?? false,
            ]);
        });

        return redirect()->route('disponibilidad.index')->with('exito', 'La franja horaria se actualizó correctamente.');
    }

    /**
     * Elimina una franja horaria de atención de cualquier profesional (RF-08).
     */
    public function destroy(Disponibilidad $disponibilidad): RedirectResponse
    {
        $disponibilidad->delete();

        return redirect()->route('disponibilidad.index');
    }

    /**
     * Verifica que la profesional ofrezca la categoría y que la franja no se
     * superponga con otra suya (se ignora `$ignorar`, la franja que se edita).
     *
     * @param  array<string, mixed>  $validated
     *
     * @throws ValidationException
     */
    private function asegurarFranjaValida(Usuario $profesional, array $validated, ?Disponibilidad $ignorar = null): void
    {
        $ofreceLaCategoria = $profesional->especialidades()
            ->where('categoria', $validated['categoria'])
            ->exists();

        if (! $ofreceLaCategoria) {
            throw ValidationException::withMessages([
                'categoria' => 'La profesional no tiene esta categoría entre sus especialidades.',
            ]);
        }

        // Una profesional no puede estar en dos franjas a la vez, aunque
        // sean de categorías distintas; dos profesionales distintas sí
        // pueden coincidir (RF-T01).
        $seSuperpone = $profesional->disponibilidades()
            ->when($ignorar, fn ($query) => $query->whereKeyNot($ignorar->getKey()))
            ->where('dia_semana', $validated['dia_semana'])
            ->where('hora_inicio', '<', $validated['hora_fin'])
            ->where('hora_fin', '>', $validated['hora_inicio'])
            ->exists();

        if ($seSuperpone) {
            throw ValidationException::withMessages([
                'hora_inicio' => 'La franja se superpone con otra ya configurada para esa profesional ese día.',
            ]);
        }
    }
}
