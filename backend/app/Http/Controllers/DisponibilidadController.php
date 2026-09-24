<?php

namespace App\Http\Controllers;

use App\Enums\DiaSemana;
use App\Models\Disponibilidad;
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
     * Lista las franjas horarias configuradas por la administradora (RF-08).
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Disponibilidad/Index', [
            'franjas' => $request->user()
                ->disponibilidades()
                ->orderByRaw("case dia_semana
                    when 'lunes' then 1 when 'martes' then 2 when 'miercoles' then 3
                    when 'jueves' then 4 when 'viernes' then 5 when 'sabado' then 6
                    else 7 end")
                ->orderBy('hora_inicio')
                ->get(['id', 'dia_semana', 'hora_inicio', 'hora_fin']),
        ]);
    }

    /**
     * Da de alta una franja horaria de atención (RF-08).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dia_semana' => ['required', Rule::enum(DiaSemana::class)],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $administradora = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);

            $seSuperpone = $administradora->disponibilidades()
                ->where('dia_semana', $validated['dia_semana'])
                ->where('hora_inicio', '<', $validated['hora_fin'])
                ->where('hora_fin', '>', $validated['hora_inicio'])
                ->exists();

            if ($seSuperpone) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'La franja se superpone con otra ya configurada para ese día.',
                ]);
            }

            $administradora->disponibilidades()->create($validated);
        });

        return redirect()->route('disponibilidad.index');
    }

    /**
     * Elimina una franja horaria de atención (RF-08).
     */
    public function destroy(Request $request, Disponibilidad $disponibilidad): RedirectResponse
    {
        abort_unless($disponibilidad->administradora_id === $request->user()->id, 403);

        $disponibilidad->delete();

        return redirect()->route('disponibilidad.index');
    }
}
