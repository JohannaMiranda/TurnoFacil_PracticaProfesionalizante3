<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaServicio;
use App\Models\Combo;
use App\Models\Servicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ServicioController extends Controller
{
    /**
     * Lista el catálogo de servicios activos para que la clienta elija cuál
     * reservar (RF-07): primero elige la categoría y después el servicio o
     * combo. Los adicionales no se listan: solo se suman a un servicio
     * principal al elegir el horario (RF-S03).
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'categoria' => ['nullable', Rule::enum(CategoriaServicio::class)],
        ]);

        return Inertia::render('Servicios/Catalogo', [
            'categoria' => $validated['categoria'] ?? null,
            'servicios' => Servicio::where('activo', true)
                ->where('es_adicional', false)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'categoria', 'duracion_min', 'duracion_max', 'precio']),
            // RF-C04: la clienta puede elegir un combo en vez de servicios
            // sueltos. Un combo mixto aparece en las dos categorías.
            'combos' => Combo::where('activo', true)
                ->with('servicios:id,categoria')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'precio', 'duracion_minutos'])
                ->map(fn (Combo $combo) => [
                    'id' => $combo->id,
                    'nombre' => $combo->nombre,
                    'precio' => $combo->precio,
                    'duracion_minutos' => $combo->duracion_minutos,
                    'categorias' => $combo->servicios->pluck('categoria')->unique()->values(),
                ]),
        ]);
    }

    /**
     * Listado de gestión de la administradora: todos los servicios activos,
     * incluidos los adicionales, con acceso a editarlos y darlos de baja
     * (RF-04 a RF-06).
     */
    public function gestion(): Response
    {
        return Inertia::render('Admin/Servicios/Index', [
            // La vista agrupa por categoría; acá alcanza con principales antes que adicionales.
            'servicios' => Servicio::where('activo', true)
                ->orderBy('es_adicional')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'categoria', 'duracion_min', 'duracion_max', 'es_adicional', 'precio']),
        ]);
    }

    /**
     * Muestra el formulario de alta de servicio (RF-04).
     */
    public function create(): Response
    {
        return Inertia::render('Servicios/Crear');
    }

    /**
     * Da de alta un nuevo servicio en el catálogo (RF-04, RF-S01, RF-S02).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglasValidacion());

        DB::transaction(function () use ($validated) {
            $this->asegurarNombreUnicoEntreActivos($validated['nombre']);

            Servicio::create([
                ...$validated,
                'activo' => true,
            ]);
        });

        return redirect()->route('admin.servicios.index')->with('exito', 'El servicio se guardó correctamente.');
    }

    /**
     * Muestra el formulario de edición de un servicio (RF-05).
     */
    public function edit(Servicio $servicio): Response
    {
        abort_unless($servicio->activo, 404);

        return Inertia::render('Servicios/Editar', [
            'servicio' => $servicio,
        ]);
    }

    /**
     * Actualiza los datos de un servicio (RF-05, RF-S01).
     *
     * Los turnos ya reservados conservan su propio precio_servicio y hora_fin,
     * calculados al momento de la reserva, por lo que no se ven afectados.
     */
    public function update(Request $request, Servicio $servicio): RedirectResponse
    {
        abort_unless($servicio->activo, 404);

        $validated = $request->validate($this->reglasValidacion($servicio));

        DB::transaction(function () use ($validated, $servicio) {
            $this->asegurarNombreUnicoEntreActivos($validated['nombre'], $servicio);

            $servicio->update($validated);
        });

        return redirect()->route('admin.servicios.index')->with('exito', 'El servicio se guardó correctamente.');
    }

    /**
     * Da de baja lógica un servicio: deja de listarse para nuevas reservas pero
     * conserva su historial de turnos (RF-06). Nunca se elimina físicamente: la
     * clave foránea de `turnos.servicio_id` ya lo impide (restrictOnDelete).
     */
    public function destroy(Servicio $servicio): RedirectResponse
    {
        $servicio->update(['activo' => false]);

        return redirect()->route('admin.servicios.index')->with('exito', 'El servicio se dio de baja correctamente.');
    }

    /**
     * Reglas de validación compartidas entre alta y edición (RF-04/RF-05,
     * RF-S01/RF-S02). La duración es un rango (mínimo y máximo, p. ej. "45 a
     * 60 minutos"): la agenda bloquea el máximo del rango (RF-S05).
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglasValidacion(?Servicio $servicio = null): array
    {
        $nombreUnico = Rule::unique('servicios', 'nombre')->where('activo', true);

        if ($servicio) {
            $nombreUnico = $nombreUnico->ignore($servicio);
        }

        return [
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'categoria' => ['required', Rule::enum(CategoriaServicio::class)],
            'duracion_min' => ['required', 'integer', 'min:1'],
            'duracion_max' => ['required', 'integer', 'gte:duracion_min'],
            'es_adicional' => ['boolean'],
            'precio' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Repite, con lockForUpdate() dentro de la transacción de escritura, la misma
     * comprobación de unicidad que ya hizo la validación de la request. La validación
     * corre antes de la transacción, así que dos requests concurrentes podrían pasarla
     * ambas para el mismo nombre; este segundo chequeo bloqueado cierra esa ventana.
     */
    private function asegurarNombreUnicoEntreActivos(string $nombre, ?Servicio $servicio = null): void
    {
        $conflicto = Servicio::where('nombre', $nombre)
            ->where('activo', true)
            ->when($servicio, fn ($query) => $query->where('id', '!=', $servicio->id))
            ->lockForUpdate()
            ->exists();

        throw_if($conflicto, ValidationException::withMessages([
            'nombre' => trans('validation.unique', ['attribute' => trans('validation.attributes.nombre')]),
        ]));
    }
}
