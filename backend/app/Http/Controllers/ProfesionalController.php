<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaServicio;
use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglasValidacionAlta());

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
    public function update(Request $request, Usuario $profesional): RedirectResponse
    {
        abort_unless($profesional->rol === Rol::Profesional, 404);

        $validated = $request->validate($this->reglasValidacionEdicion($profesional));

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
     * @return array<string, array<int, mixed>>
     */
    private function reglasValidacionAlta(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'apellido' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')],
            'telefono' => ['required', 'string', 'regex:'.self::PATRON_TELEFONO],
            'password' => ['required', 'string', 'min:8'],
            ...$this->reglasEspecialidadesYServicios(),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglasValidacionEdicion(Usuario $profesional): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'apellido' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')->ignore($profesional)],
            'telefono' => ['nullable', 'string', 'regex:'.self::PATRON_TELEFONO],
            ...$this->reglasEspecialidadesYServicios(),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglasEspecialidadesYServicios(): array
    {
        return [
            'especialidades' => ['required', 'array', 'min:1'],
            'especialidades.*' => [Rule::enum(CategoriaServicio::class)],
            'servicios' => ['array'],
            'servicios.*' => [Rule::exists('servicios', 'id')->where('activo', true)],
        ];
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
