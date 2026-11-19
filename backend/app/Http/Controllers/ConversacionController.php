<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Models\MensajeDirecto;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Chats individuales entre una clienta y una profesional. La clienta elige
 * con qué profesional hablar; la profesional ve la lista de clientas que le
 * escribieron y elige a quién responder. La administradora no participa.
 */
class ConversacionController extends Controller
{
    /**
     * Lista de interlocutoras: para la clienta, las profesionales activas (y
     * aquellas con las que ya conversó); para la profesional, las clientas que
     * le escribieron. Primero las conversaciones con mensajes, la más
     * reciente arriba.
     */
    public function index(Request $request): Response
    {
        $usuario = $request->user();
        $esClienta = $usuario->rol === Rol::Clienta;
        $propia = $esClienta ? 'clienta_id' : 'profesional_id';
        $otra = $esClienta ? 'profesional_id' : 'clienta_id';

        $ultimos = MensajeDirecto::whereIn(
            'id',
            MensajeDirecto::selectRaw('max(id)')->where($propia, $usuario->id)->groupBy($otra),
        )->get()->keyBy($otra);

        $noLeidos = MensajeDirecto::where($propia, $usuario->id)
            ->where('autor_id', '!=', $usuario->id)
            ->whereNull('leido_en')
            ->selectRaw("$otra as otro_id, count(*) as total")
            ->groupBy($otra)
            ->pluck('total', 'otro_id');

        $interlocutoras = $esClienta
            ? Usuario::profesionales()
                ->where(fn (Builder $consulta) => $consulta->where('activo', true)->orWhereIn('id', $ultimos->keys()))
                ->get()
            : Usuario::where('rol', Rol::Clienta)->whereIn('id', $ultimos->keys())->get();

        $conversaciones = $interlocutoras
            ->map(function (Usuario $otraPersona) use ($ultimos, $noLeidos, $usuario) {
                $ultimo = $ultimos->get($otraPersona->id);

                return [
                    'id' => $otraPersona->id,
                    'nombre' => $otraPersona->nombre,
                    'apellido' => $otraPersona->apellido,
                    'activo' => $otraPersona->activo,
                    'no_leidos' => (int) ($noLeidos[$otraPersona->id] ?? 0),
                    'ultimo_mensaje' => $ultimo ? [
                        'texto' => Str::limit($ultimo->texto, 70),
                        'fecha' => $ultimo->created_at->toDateString(),
                        'hora' => $ultimo->created_at->format('H:i'),
                        'propio' => $ultimo->autor_id === $usuario->id,
                    ] : null,
                    'orden' => $ultimo?->id ?? 0,
                ];
            })
            ->sortBy([['orden', 'desc'], ['nombre', 'asc']])
            ->map(fn (array $conversacion) => collect($conversacion)->except('orden')->all())
            ->values();

        return Inertia::render('Mensajes/Index', [
            'conversaciones' => $conversaciones,
        ]);
    }

    /**
     * Conversación con una persona, del mensaje más antiguo al más reciente.
     * Marca como leídos los mensajes que la otra persona le envió.
     */
    public function show(Request $request, Usuario $usuario): Response
    {
        [$clientaId, $profesionalId] = $this->participantes($request->user(), $usuario);

        $mensajes = $this->mensajesDelPar($clientaId, $profesionalId)
            ->orderBy('id')
            ->get()
            ->map(fn (MensajeDirecto $mensaje) => [
                'id' => $mensaje->id,
                'propio' => $mensaje->autor_id === $request->user()->id,
                'texto' => $mensaje->texto,
                'fecha' => $mensaje->created_at->toDateString(),
                'hora' => $mensaje->created_at->format('H:i'),
                'visto' => $mensaje->leido_en !== null,
            ]);

        $this->mensajesDelPar($clientaId, $profesionalId)
            ->where('autor_id', '!=', $request->user()->id)
            ->whereNull('leido_en')
            ->update(['leido_en' => now()]);

        return Inertia::render('Mensajes/Conversacion', [
            'interlocutora' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'apellido' => $usuario->apellido,
                'rol' => $usuario->rol->value,
            ],
            'mensajes' => $mensajes,
            'puedeEscribir' => $request->user()->rol === Rol::Profesional || $usuario->activo,
        ]);
    }

    /**
     * Envía un mensaje. Una clienta no puede escribirle a una profesional dada
     * de baja; una profesional solo responde a clientas que ya le escribieron.
     */
    public function store(Request $request, Usuario $usuario): RedirectResponse
    {
        [$clientaId, $profesionalId] = $this->participantes($request->user(), $usuario);

        abort_unless($request->user()->rol === Rol::Profesional || $usuario->activo, 403);

        $validated = $request->validate([
            'texto' => ['required', 'string', 'max:2000'],
        ]);

        MensajeDirecto::create([
            'clienta_id' => $clientaId,
            'profesional_id' => $profesionalId,
            'autor_id' => $request->user()->id,
            'texto' => $validated['texto'],
        ]);

        return redirect()->route('mensajes.show', $usuario);
    }

    /**
     * Devuelve [clienta_id, profesional_id] de la conversación entre quien
     * consulta y la otra persona, o corta con 404 si el par no es válido
     * (dos clientas, dos profesionales, o una profesional con una clienta que
     * no le escribió). 404 y no 403, para no revelar quién existe.
     *
     * @return array{0: int, 1: int}
     */
    private function participantes(Usuario $quienConsulta, Usuario $otraPersona): array
    {
        if ($quienConsulta->rol === Rol::Clienta) {
            abort_unless($otraPersona->rol === Rol::Profesional, 404);

            return [$quienConsulta->id, $otraPersona->id];
        }

        abort_unless($otraPersona->rol === Rol::Clienta, 404);
        abort_unless(
            $this->mensajesDelPar($otraPersona->id, $quienConsulta->id)->exists(),
            404,
        );

        return [$otraPersona->id, $quienConsulta->id];
    }

    /**
     * @return Builder<MensajeDirecto>
     */
    private function mensajesDelPar(int $clientaId, int $profesionalId): Builder
    {
        return MensajeDirecto::where('clienta_id', $clientaId)->where('profesional_id', $profesionalId);
    }
}
