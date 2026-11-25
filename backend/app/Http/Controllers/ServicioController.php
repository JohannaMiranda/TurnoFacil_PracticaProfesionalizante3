<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroCatalogoRequest;
use App\Http\Requests\GuardarServicioRequest;
use App\Models\Servicio;
use App\Services\ComboService;
use App\Services\ServicioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ServicioController extends Controller
{
    public function __construct(
        private ServicioService $servicios,
        private ComboService $combos,
    ) {}

    /**
     * Lista el catálogo de servicios activos para que la clienta elija cuál
     * reservar (RF-07): primero elige la categoría y después el servicio o
     * combo. Los adicionales no se listan: solo se suman a un servicio
     * principal al elegir el horario (RF-S03).
     */
    public function index(FiltroCatalogoRequest $request): Response
    {
        $validated = $request->validated();

        return Inertia::render('Servicios/Catalogo', [
            'categoria' => $validated['categoria'] ?? null,
            'servicios' => $this->servicios->catalogo(),
            // RF-C04: la clienta puede elegir un combo en vez de servicios
            // sueltos. Un combo mixto aparece en las dos categorías.
            'combos' => $this->combos->catalogo(),
        ]);
    }

    /**
     * Listado de gestión de la administradora: todos los servicios activos,
     * incluidos los adicionales, con acceso a editarlos y darlos de baja
     * (RF-04 a RF-06).
     */
    public function gestion(): Response
    {
        Gate::authorize('gestionar', Servicio::class);

        return Inertia::render('Admin/Servicios/Index', [
            'servicios' => $this->servicios->paraGestion(),
        ]);
    }

    /**
     * Muestra el formulario de alta de servicio (RF-04).
     */
    public function create(): Response
    {
        Gate::authorize('gestionar', Servicio::class);

        return Inertia::render('Servicios/Crear');
    }

    /**
     * Da de alta un nuevo servicio en el catálogo (RF-04, RF-S01, RF-S02).
     */
    public function store(GuardarServicioRequest $request): RedirectResponse
    {
        Gate::authorize('gestionar', Servicio::class);

        $this->servicios->crear($request->validated());

        return redirect()->route('admin.servicios.index')->with('exito', 'El servicio se guardó correctamente.');
    }

    /**
     * Muestra el formulario de edición de un servicio (RF-05).
     */
    public function edit(Servicio $servicio): Response
    {
        Gate::authorize('gestionar', $servicio);

        abort_unless($servicio->activo, 404);

        return Inertia::render('Servicios/Editar', [
            'servicio' => $servicio,
        ]);
    }

    /**
     * Actualiza los datos de un servicio (RF-05, RF-S01).
     */
    public function update(GuardarServicioRequest $request, Servicio $servicio): RedirectResponse
    {
        Gate::authorize('gestionar', $servicio);

        abort_unless($servicio->activo, 404);

        $this->servicios->actualizar($servicio, $request->validated());

        return redirect()->route('admin.servicios.index')->with('exito', 'El servicio se guardó correctamente.');
    }

    /**
     * Da de baja lógica un servicio (RF-06): conserva su historial de turnos.
     */
    public function destroy(Servicio $servicio): RedirectResponse
    {
        Gate::authorize('gestionar', $servicio);

        $this->servicios->darDeBaja($servicio);

        return redirect()->route('admin.servicios.index')->with('exito', 'El servicio se dio de baja correctamente.');
    }
}
