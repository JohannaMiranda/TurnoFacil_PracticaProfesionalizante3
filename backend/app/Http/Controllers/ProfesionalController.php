<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\GuardarProfesionalRequest;
use App\Models\Usuario;
use App\Services\ProfesionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProfesionalController extends Controller
{
    public function __construct(private ProfesionalService $profesionales) {}

    /**
     * Lista todas las profesionales (activas e inactivas) con sus especialidades (RF-M01).
     */
    public function index(): Response
    {
        Gate::authorize('gestionar', Usuario::class);

        return Inertia::render('Admin/Profesionales/Index', [
            'profesionales' => $this->profesionales->listar()
                ->map(fn (Usuario $profesional) => $this->presentar($profesional)),
        ]);
    }

    /**
     * Muestra el formulario de alta de una profesional (RF-M01).
     */
    public function create(): Response
    {
        Gate::authorize('gestionar', Usuario::class);

        return Inertia::render('Admin/Profesionales/Crear', [
            'servicios' => $this->profesionales->serviciosParaFormulario(),
        ]);
    }

    /**
     * Da de alta una nueva profesional: crea su usuario de acceso (RF-M02),
     * sus especialidades y los servicios que ofrece (RF-M05).
     */
    public function store(GuardarProfesionalRequest $request): RedirectResponse
    {
        Gate::authorize('gestionar', Usuario::class);

        $this->profesionales->crear($request->validated());

        return redirect()->route('admin.profesionales.index');
    }

    /**
     * Muestra el formulario de edición de una profesional (RF-M01).
     */
    public function edit(Usuario $profesional): Response
    {
        Gate::authorize('gestionar', $profesional);

        abort_unless($profesional->rol === Rol::Profesional, 404);

        $profesional->load(['especialidades', 'serviciosOfrecidos']);

        return Inertia::render('Admin/Profesionales/Editar', [
            'profesional' => [
                ...$this->presentar($profesional),
                'servicios_ofrecidos' => $profesional->serviciosOfrecidos->pluck('id'),
            ],
            'servicios' => $this->profesionales->serviciosParaFormulario(),
        ]);
    }

    /**
     * Actualiza los datos, especialidades y servicios ofrecidos de una
     * profesional (RF-M01, RF-M05).
     */
    public function update(GuardarProfesionalRequest $request, Usuario $profesional): RedirectResponse
    {
        Gate::authorize('gestionar', $profesional);

        abort_unless($profesional->rol === Rol::Profesional, 404);

        $this->profesionales->actualizar($profesional, $request->validated());

        return redirect()->route('admin.profesionales.edit', $profesional);
    }

    /**
     * Da de baja lógica una profesional (RF-M04).
     */
    public function destroy(Usuario $profesional): RedirectResponse
    {
        Gate::authorize('gestionar', $profesional);

        abort_unless($profesional->rol === Rol::Profesional, 404);

        $this->profesionales->darDeBaja($profesional);

        return redirect()->route('admin.profesionales.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function presentar(Usuario $profesional): array
    {
        return [
            'id' => $profesional->id,
            'nombre' => $profesional->nombre,
            'apellido' => $profesional->apellido,
            'email' => $profesional->email,
            'telefono' => $profesional->telefono,
            'activo' => $profesional->activo,
            'especialidades' => $profesional->especialidades->pluck('categoria')->map(fn ($categoria) => $categoria->value),
        ];
    }
}
