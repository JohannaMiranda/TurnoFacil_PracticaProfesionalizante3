<?php

namespace App\Http\Controllers;

use App\Models\Combo;
use App\Models\Servicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ComboController extends Controller
{
    /**
     * Lista todos los combos (activos e inactivos) con sus servicios (RF-C01).
     */
    public function index(): Response
    {
        return Inertia::render('Combos/Index', [
            'combos' => Combo::with('servicios')->orderBy('nombre')->get()->map(fn (Combo $combo) => $this->presentar($combo)),
        ]);
    }

    /**
     * Muestra el formulario de alta de un combo (RF-C01).
     */
    public function create(): Response
    {
        return Inertia::render('Combos/Crear', [
            'servicios' => $this->serviciosParaFormulario(),
        ]);
    }

    /**
     * Da de alta un combo: precio = suma de sus servicios menos 20 %,
     * duración fija de 2 horas (RF-C02).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglasValidacion());

        DB::transaction(function () use ($validated, $request) {
            $servicios = Servicio::whereIn('id', $validated['servicios'])->get();

            $combo = Combo::create([
                'nombre' => $validated['nombre'],
                'precio' => round($servicios->sum('precio') * 0.8, 2),
                'duracion_minutos' => 120,
                'activo' => true,
                'creado_por' => $request->user()->id,
            ]);

            $combo->servicios()->sync($validated['servicios']);
        });

        return redirect()->route('combos.index')->with('exito', 'El combo se guardó correctamente.');
    }

    /**
     * Muestra el formulario de edición de un combo (RF-C01).
     */
    public function edit(Combo $combo): Response
    {
        abort_unless($combo->activo, 404);

        $combo->load('servicios');

        return Inertia::render('Combos/Editar', [
            'combo' => $this->presentar($combo),
            'servicios' => $this->serviciosParaFormulario(),
        ]);
    }

    /**
     * Actualiza el nombre y los servicios de un combo; el precio se recalcula
     * a partir de los servicios vigentes (RF-C01).
     *
     * Los turnos ya reservados con este combo conservan su propio
     * precio_total y duracion_total, calculados al momento de la reserva.
     */
    public function update(Request $request, Combo $combo): RedirectResponse
    {
        abort_unless($combo->activo, 404);

        $validated = $request->validate($this->reglasValidacion($combo));

        DB::transaction(function () use ($validated, $combo) {
            $servicios = Servicio::whereIn('id', $validated['servicios'])->get();

            $combo->update([
                'nombre' => $validated['nombre'],
                'precio' => round($servicios->sum('precio') * 0.8, 2),
            ]);

            $combo->servicios()->sync($validated['servicios']);
        });

        return redirect()->route('combos.edit', $combo);
    }

    /**
     * Da de baja lógica un combo: deja de ofrecerse en la reserva, pero los
     * turnos ya reservados conservan sus servicios y su precio (RF-C05).
     */
    public function destroy(Combo $combo): RedirectResponse
    {
        $combo->update(['activo' => false]);

        return redirect()->route('combos.index')->with('exito', 'El combo se dio de baja correctamente.');
    }

    /**
     * Vuelve a habilitar un combo dado de baja. No se habilita si alguno de
     * sus servicios sigue dado de baja: la clienta no podría reservarlo.
     */
    public function habilitar(Combo $combo): RedirectResponse
    {
        $combo->load('servicios');

        $serviciosDeBaja = $combo->servicios->where('activo', false)->pluck('nombre');

        if ($serviciosDeBaja->isNotEmpty()) {
            return redirect()->route('combos.index')->withErrors([
                'habilitar' => 'No se puede habilitar "'.$combo->nombre.'" porque tiene servicios dados de baja: '.$serviciosDeBaja->implode(', ').'.',
            ]);
        }

        $combo->update(['activo' => true]);

        return redirect()->route('combos.index')->with('exito', 'El combo se habilitó nuevamente.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglasValidacion(?Combo $combo = null): array
    {
        $nombreUnico = Rule::unique('combos', 'nombre');

        if ($combo) {
            $nombreUnico = $nombreUnico->ignore($combo);
        }

        return [
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'servicios' => ['required', 'array', 'min:2'],
            'servicios.*' => [Rule::exists('servicios', 'id')->where('activo', true)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentar(Combo $combo): array
    {
        return [
            'id' => $combo->id,
            'nombre' => $combo->nombre,
            'precio' => $combo->precio,
            'duracion_minutos' => $combo->duracion_minutos,
            'activo' => $combo->activo,
            'servicios' => $combo->servicios->map(fn (Servicio $servicio) => [
                'id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'categoria' => $servicio->categoria->value,
            ]),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function serviciosParaFormulario()
    {
        return Servicio::where('activo', true)
            ->where('es_adicional', false)
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'categoria', 'precio'])
            ->map(fn (Servicio $servicio) => [
                'id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'categoria' => $servicio->categoria->value,
                'precio' => $servicio->precio,
            ]);
    }
}
