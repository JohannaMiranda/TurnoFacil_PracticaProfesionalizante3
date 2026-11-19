<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use App\Models\Mensaje;
use App\Models\MensajeDirecto;
use App\Models\Usuario;
use App\Support\FechaSimulada;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'exito' => fn () => $request->session()->get('exito'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'chat' => [
                'noLeidos' => fn () => $this->mensajesNoLeidos($request->user()),
            ],
            'mensajes' => [
                'noLeidos' => fn () => $this->mensajesDirectosNoLeidos($request->user()),
            ],
            'fechaEfectiva' => $this->fechaEfectiva($request),
            'negocio' => [
                'whatsapp' => preg_replace('/\D+/', '', (string) config('turnofacil.whatsapp')),
                'ubicacion' => $this->ubicacionDelLocal(),
            ],
        ];
    }

    /**
     * Ubicación del local para el mapa; null si faltan o son inválidas las
     * coordenadas (así el frontend no dibuja un mapa roto).
     *
     * @return array{nombre: string, latitud: float, longitud: float}|null
     */
    private function ubicacionDelLocal(): ?array
    {
        $latitud = config('turnofacil.ubicacion.latitud');
        $longitud = config('turnofacil.ubicacion.longitud');

        if (! is_numeric($latitud) || ! is_numeric($longitud)
            || abs((float) $latitud) > 90 || abs((float) $longitud) > 180) {
            return null;
        }

        return [
            'nombre' => (string) config('turnofacil.ubicacion.nombre'),
            'latitud' => (float) $latitud,
            'longitud' => (float) $longitud,
        ];
    }

    /**
     * Fecha y hora efectivas (la simulada si hay simulación) en la zona
     * horaria del negocio. El frontend la usa en vez de new Date() para
     * cualquier cálculo de fecha. 'simulacion' es null con el modo apagado.
     *
     * @return array{ahora: string, hoy: string, simulacion: array{simulando: bool}|null}
     */
    private function fechaEfectiva(Request $request): array
    {
        $ahora = now()->setTimezone(FechaSimulada::ZONA);

        return [
            'ahora' => $ahora->toIso8601String(),
            'hoy' => $ahora->toDateString(),
            'simulacion' => FechaSimulada::habilitada()
                ? ['simulando' => FechaSimulada::simulando($request)]
                : null,
        ];
    }

    /**
     * Mensajes del chat interno posteriores a la última vez que esta
     * usuaria lo vio, sin contar los suyos propios (RF-CH02). Siempre 0 para
     * una clienta, que no tiene acceso al chat.
     */
    /**
     * Mensajes de chats individuales que la clienta o la profesional todavía
     * no leyó (el contador del menú). La administradora no tiene.
     */
    private function mensajesDirectosNoLeidos(?Usuario $usuario): int
    {
        $columna = match ($usuario?->rol) {
            Rol::Clienta => 'clienta_id',
            Rol::Profesional => 'profesional_id',
            default => null,
        };

        if ($columna === null) {
            return 0;
        }

        return MensajeDirecto::where($columna, $usuario->id)
            ->where('autor_id', '!=', $usuario->id)
            ->whereNull('leido_en')
            ->count();
    }

    private function mensajesNoLeidos(?Usuario $usuario): int
    {
        if (! $usuario || ! in_array($usuario->rol, [Rol::Administradora, Rol::Profesional], true)) {
            return 0;
        }

        return Mensaje::where('usuario_id', '!=', $usuario->id)
            ->when($usuario->chat_visto_en, fn ($consulta) => $consulta->where('created_at', '>', $usuario->chat_visto_en))
            ->count();
    }
}
