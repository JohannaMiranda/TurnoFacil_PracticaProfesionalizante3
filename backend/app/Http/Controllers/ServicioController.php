<?php

namespace App\Http\Controllers;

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
     * Lista el catálogo de servicios activos para que la clienta elija cuál reservar (RF-07).
     */
    public function index(): Response
    {
        return Inertia::render('Servicios/Catalogo', [
            // 'duracion_minutos' expone duracion_max: el contrato con el
            // frontend sigue siendo un único número por ahora (ver nota en
            // reglasValidacion()).
            'servicios' => Servicio::where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'duracion_max', 'precio'])
                ->map(fn (Servicio $servicio) => [
                    'id' => $servicio->id,
                    'nombre' => $servicio->nombre,
                    'duracion_minutos' => $servicio->duracion_max,
                    'precio' => $servicio->precio,
                ]),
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
     * Da de alta un nuevo servicio en el catálogo (RF-04).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglasValidacion());

        DB::transaction(function () use ($validated) {
            $this->asegurarNombreUnicoEntreActivos($validated['nombre']);

            Servicio::create([
                'nombre' => $validated['nombre'],
                'duracion_min' => $validated['duracion_minutos'],
                'duracion_max' => $validated['duracion_minutos'],
                'precio' => $validated['precio'],
                'activo' => true,
            ]);
        });

        return redirect()->route('servicios.create');
    }

    /**
     * Muestra el formulario de edición de un servicio (RF-05).
     */
    public function edit(Servicio $servicio): Response
    {
        abort_unless($servicio->activo, 404);

        return Inertia::render('Servicios/Editar', [
            'servicio' => [
                ...$servicio->toArray(),
                'duracion_minutos' => $servicio->duracion_max,
            ],
        ]);
    }

    /**
     * Actualiza nombre, duración o precio de un servicio (RF-05).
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

            $servicio->update([
                'nombre' => $validated['nombre'],
                'duracion_min' => $validated['duracion_minutos'],
                'duracion_max' => $validated['duracion_minutos'],
                'precio' => $validated['precio'],
            ]);
        });

        return redirect()->route('servicios.edit', $servicio);
    }

    /**
     * Da de baja lógica un servicio: deja de listarse para nuevas reservas pero
     * conserva su historial de turnos (RF-06). Nunca se elimina físicamente: la
     * clave foránea de `turnos.servicio_id` ya lo impide (restrictOnDelete).
     */
    public function destroy(Servicio $servicio): RedirectResponse
    {
        $servicio->update(['activo' => false]);

        return redirect()->route('servicios.create');
    }

    /**
     * Reglas de validación de nombre, duración y precio compartidas entre alta y edición (RF-04/RF-05).
     *
     * El campo sigue llamándose 'duracion_minutos' en la request (no se tocan
     * los formularios todavía): se persiste como `duracion_min = duracion_max`
     * = ese valor. El ABM de la ampliación multi-profesional es el que va a
     * exponer un rango real y la categoría del servicio.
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
            'duracion_minutos' => ['required', 'integer', 'min:1'],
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
