<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarComboRequest;
use App\Models\Combo;
use App\Models\Servicio;
use App\Services\ComboService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ComboController extends Controller
{
    public function __construct(private ComboService $combos) {}

    /**
     * Lista todos los combos (activos e inactivos) con sus servicios (RF-C01).
     */
    public function index(): Response
    {
        Gate::authorize('gestionar', Combo::class);

        return Inertia::render('Combos/Index', [
            'combos' => $this->combos->listar()->map(fn (Combo $combo) => $this->presentar($combo)),
        ]);
    }

    /**
     * Muestra el formulario de alta de un combo (RF-C01).
     */
    public function create(): Response
    {
        Gate::authorize('gestionar', Combo::class);

        return Inertia::render('Combos/Crear', [
            'servicios' => $this->combos->serviciosParaFormulario(),
        ]);
    }

    /**
     * Da de alta un combo: precio = suma de sus servicios menos 20 %,
     * duración fija de 2 horas (RF-C02).
     */
    public function store(GuardarComboRequest $request): RedirectResponse
    {
        Gate::authorize('gestionar', Combo::class);

        $this->combos->crear($request->validated(), $request->user());

        return redirect()->route('combos.index')->with('exito', 'El combo se guardó correctamente.');
    }

    /**
     * Muestra el formulario de edición de un combo (RF-C01).
     */
    public function edit(Combo $combo): Response
    {
        Gate::authorize('gestionar', $combo);

        abort_unless($combo->activo, 404);

        $combo->load('servicios');

        return Inertia::render('Combos/Editar', [
            'combo' => $this->presentar($combo),
            'servicios' => $this->combos->serviciosParaFormulario(),
        ]);
    }

    /**
     * Actualiza el nombre y los servicios de un combo; el precio se recalcula
     * a partir de los servicios vigentes (RF-C01).
     */
    public function update(GuardarComboRequest $request, Combo $combo): RedirectResponse
    {
        Gate::authorize('gestionar', $combo);

        abort_unless($combo->activo, 404);

        $this->combos->actualizar($combo, $request->validated());

        return redirect()->route('combos.edit', $combo);
    }

    /**
     * Da de baja lógica un combo (RF-C05).
     */
    public function destroy(Combo $combo): RedirectResponse
    {
        Gate::authorize('gestionar', $combo);

        $this->combos->darDeBaja($combo);

        return redirect()->route('combos.index')->with('exito', 'El combo se dio de baja correctamente.');
    }

    /**
     * Vuelve a habilitar un combo dado de baja. No se habilita si alguno de
     * sus servicios sigue dado de baja: la clienta no podría reservarlo.
     */
    public function habilitar(Combo $combo): RedirectResponse
    {
        Gate::authorize('gestionar', $combo);

        $serviciosDeBaja = $this->combos->serviciosDeBaja($combo);

        if ($serviciosDeBaja->isNotEmpty()) {
            return redirect()->route('combos.index')->withErrors([
                'habilitar' => 'No se puede habilitar "'.$combo->nombre.'" porque tiene servicios dados de baja: '.$serviciosDeBaja->implode(', ').'.',
            ]);
        }

        $this->combos->habilitar($combo);

        return redirect()->route('combos.index')->with('exito', 'El combo se habilitó nuevamente.');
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
}
