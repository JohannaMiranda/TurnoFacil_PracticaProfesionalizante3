<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\GuardarProfesionalRequest;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProfesionalController extends Controller
{
    /**
     * Celular: dígitos, espacios y los símbolos habituales (+, -, paréntesis).
     */
    private const PATRON_TELEFONO = '/^[0-9+()\s-]{6,30}$/';

    /**
     * Lista todas las profesionales (activas e inactivas) con sus especialidades (RF-M01).
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Profesionales/Index', [
            'profesionales' => Usuario::profesionales()
                ->with('especialidades')
                ->orderBy('nombre')
                ->get()
                ->map(fn (Usuario $profesional) => $this->presentar($profesional)),
        ]);
    }

    /**
     * Muestra el formulario de alta de una profesional (RF-M01).
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Profesionales/Crear', [
            'servicios' => $this->serviciosParaFormulario(),
        ]);
    }

    /**
     * Da de alta una nueva profesional: crea su usuario de acceso (RF-M02),
     * sus especialidades y los servicios que ofrece (RF-M05). No puede
     * existir una profesional sin usuario: es la misma fila (ver
     * docs/decisiones.md, "Ampliación multi-profesional — modelo de datos").
     */
    public function store(GuardarProfesionalRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $profesional = Usuario::create([
                'nombre' => $validated['nombre'],
                'apellido' => $validated['apellido'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'password' => $validated['password'],
                'rol' => Rol::Profesional,
            ]);

            $this->sincronizarEspecialidadesYServicios($profesional, $validated);
        });

        return redirect()->route('admin.profesionales.index');
    }

    /**
     * Muestra el formulario de edición de una profesional (RF-M01).
     */
    public function edit(Usuario $profesional): Response
    {
        abort_unless($profesional->rol === Rol::Profesional, 404);

        $profesional->load(['especialidades', 'serviciosOfrecidos']);

        return Inertia::render('Admin/Profesionales/Editar', [
            'profesional' => [
                ...$this->presentar($profesional),
                'servicios_ofrecidos' => $profesional->serviciosOfrecidos->pluck('id'),
            ],
            'servicios' => $this->serviciosParaFormulario(),
        ]);
    }

    /**
     * Actualiza los datos, especialidades y servicios ofrecidos de una
     * profesional (RF-M01, RF-M05).
     */
    public function update(GuardarProfesionalRequest $request, Usuario $profesional): RedirectResponse
    {
        abort_unless($profesional->rol === Rol::Profesional, 404);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $profesional) {
            $profesional->update([
                'nombre' => $validated['nombre'],
                'apellido' => $validated['apellido'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'] ?? null,
            ]);

            $this->sincronizarEspecialidadesYServicios($profesional, $validated);
        });

        return redirect()->route('admin.profesionales.edit', $profesional);
    }

    /**
     * Da de baja lógica una profesional: deja de aparecer en la reserva, pero
     * conserva su historial de turnos (RF-M04).
     */
    public function destroy(Usuario $profesional): RedirectResponse
    {
        abort_unless($profesional->rol === Rol::Profesional, 404);

        $profesional->update(['activo' => false]);

        return redirect()->route('admin.profesionales.index');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function sincronizarEspecialidadesYServicios(Usuario $profesional, array $validated): void
    {
        $profesional->especialidades()->delete();
        $profesional->especialidades()->createMany(
            collect($validated['especialidades'])->map(fn ($categoria) => ['categoria' => $categoria])->all()
        );

        $profesional->serviciosOfrecidos()->sync(
            Servicio::whereIn('id', $validated['servicios'] ?? [])
                ->whereIn('categoria', $validated['especialidades'])
                ->pluck('id')
                ->all()
        );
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

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function serviciosParaFormulario(): Collection
    {
        return Servicio::where('activo', true)
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'categoria'])
            ->map(fn (Servicio $servicio) => [
                'id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'categoria' => $servicio->categoria->value,
            ]);
    }
}
