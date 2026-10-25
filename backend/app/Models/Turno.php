<?php

namespace App\Models;

use App\Enums\DiaSemana;
use App\Enums\EstadoTurno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'clienta_id',
    'servicio_id',
    'fecha',
    'hora_inicio',
    'hora_fin',
    'precio_servicio',
    'estado',
    'motivo_cancelacion',
])]
class Turno extends Model
{
    use HasFactory;

    /**
     * Separación, en minutos, entre los inicios de turno ofrecidos a la clienta.
     */
    public const PASO_MINUTOS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Formato explícito 'Y-m-d': sin esto, el cast 'date' por defecto persiste
            // con hora ("Y-m-d 00:00:00"), que SQLite guarda tal cual (a diferencia de
            // una columna DATE de MySQL, que descarta la hora) y que una comparación
            // directa `where('fecha', ...)` no matchea contra un string sin hora.
            'fecha' => 'date:Y-m-d',
            'precio_servicio' => 'decimal:2',
            'estado' => EstadoTurno::class,
        ];
    }

    /**
     * Inicios de turno libres para reservar un servicio en una fecha (RF-09):
     * el bloque completo cabe en una franja de atención del día y no se
     * superpone con un turno vigente (pendiente o confirmado). El turno
     * $excluido, si se indica, no bloquea horarios (se usa al reprogramarlo).
     *
     * @return list<string>
     */
    public static function horariosLibres(Servicio $servicio, Carbon $fecha, ?Turno $excluido = null): array
    {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];
        $duracion = $servicio->duracion_minutos;

        $franjas = Disponibilidad::where('dia_semana', $dia)->get(['hora_inicio', 'hora_fin']);

        $turnosVigentes = self::where('fecha', $fecha->toDateString())
            ->whereIn('estado', [EstadoTurno::Pendiente, EstadoTurno::Confirmado])
            ->when($excluido, fn ($consulta) => $consulta->whereKeyNot($excluido->id))
            ->get(['id', 'hora_inicio', 'hora_fin']);

        $minutoActual = $fecha->isToday() ? now()->hour * 60 + now()->minute : -1;

        $horarios = [];

        foreach ($franjas as $franja) {
            $finFranja = self::aMinutos($franja->hora_fin);

            for ($inicio = self::aMinutos($franja->hora_inicio); $inicio + $duracion <= $finFranja; $inicio += self::PASO_MINUTOS) {
                if ($inicio <= $minutoActual || self::superponeConTurno($inicio, $inicio + $duracion, $turnosVigentes)) {
                    continue;
                }

                $horarios[$inicio] = self::desdeMinutos($inicio);
            }
        }

        ksort($horarios);

        return array_values($horarios);
    }

    /**
     * @param  Collection<int, Turno>  $turnos
     */
    private static function superponeConTurno(int $inicio, int $fin, Collection $turnos): bool
    {
        return $turnos->contains(fn (Turno $turno) => $inicio < self::aMinutos($turno->hora_fin)
            && $fin > self::aMinutos($turno->hora_inicio));
    }

    /**
     * Convierte "HH:MM" o "HH:MM:SS" a minutos desde la medianoche.
     */
    private static function aMinutos(string $hora): int
    {
        [$horas, $minutos] = explode(':', $hora);

        return (int) $horas * 60 + (int) $minutos;
    }

    private static function desdeMinutos(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }

    /**
     * Bloquea, dentro de una transacción, las franjas de disponibilidad del día de
     * semana de $fecha, para serializar entre sí las reservas, reprogramaciones y
     * cancelaciones concurrentes de esa fecha sin serializar las de otras fechas
     * (RF-10, RF-11, RF-12).
     */
    public static function bloquearAgenda(Carbon $fecha): void
    {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];

        Disponibilidad::where('dia_semana', $dia)->lockForUpdate()->get(['id']);
    }

    /**
     * Un turno todavía no llegó a un estado final: puede confirmarse, marcarse
     * como atendido, cancelarse o reprogramarse (por la administradora, sin la
     * anticipación mínima que solo aplica a la propia clienta — ver
     * esModificable()).
     */
    public function estaActivo(): bool
    {
        return in_array($this->estado, [EstadoTurno::Pendiente, EstadoTurno::Confirmado], true);
    }

    /**
     * Un turno puede reprogramarse o cancelarse por la clienta si está activo y
     * faltan al menos 2 horas para su horario original (RF-11, RF-12).
     */
    public function esModificable(): bool
    {
        $inicio = $this->fecha->copy()->setTimeFromTimeString($this->hora_inicio);

        return $this->estaActivo() && $inicio->gte(now()->addHours(2));
    }

    /**
     * Relee este turno bajo un lock de fila (SELECT ... FOR UPDATE) y actualiza
     * $this con los datos frescos, para que dos operaciones concurrentes sobre
     * el mismo turno (confirmar, atender, cancelar o reprogramar, ya sea por la
     * administradora o por la propia clienta) se serialicen entre sí en vez de
     * pisarse sin validar el estado real (RF-11, RF-12, RF-13).
     *
     * @return $this
     */
    public function bloquearFila(): static
    {
        $this->setRawAttributes(
            self::lockForUpdate()->findOrFail($this->getKey())->getAttributes(),
            true,
        );

        return $this;
    }

    /**
     * Fecha a preseleccionar en el formulario de reprogramar un turno: la
     * elegida por el usuario si la mandó, o si no la fecha original del turno,
     * sin ofrecer nunca por defecto una fecha ya pasada (RF-11, RF-13).
     */
    public static function fechaFormularioReprogramar(self $turno, ?string $fechaSeleccionada): Carbon
    {
        return $fechaSeleccionada !== null
            ? Carbon::createFromFormat('Y-m-d', $fechaSeleccionada)->startOfDay()
            : $turno->fecha->copy()->max(Carbon::today());
    }

    /**
     * Reprograma el turno a un nuevo horario libre: bloquea la agenda de la
     * fecha destino, vuelve a comprobar que el turno siga activo y que el
     * horario siga libre, y recién entonces actualiza fecha/hora_inicio/hora_fin.
     * Lógica común a RF-11 (clienta) y RF-13 (administradora); $validarAdicional,
     * si se indica, corre después de la comprobación de estado y antes de la de
     * disponibilidad — ahí es donde RF-11 agrega la anticipación mínima de 2
     * horas, que RF-13 no exige.
     *
     * @param  (callable(self): void)|null  $validarAdicional
     *
     * @throws ValidationException
     */
    public function reprogramarA(Carbon $nuevaFecha, string $horaInicio, ?callable $validarAdicional = null): void
    {
        DB::transaction(function () use ($nuevaFecha, $horaInicio, $validarAdicional) {
            self::bloquearAgenda($nuevaFecha);

            $this->bloquearFila();

            if (! $this->estaActivo()) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'Solo se pueden reprogramar turnos pendientes o confirmados.',
                ]);
            }

            if ($validarAdicional) {
                $validarAdicional($this);
            }

            $servicio = $this->servicio;

            if (! in_array($horaInicio, self::horariosLibres($servicio, $nuevaFecha, $this), true)) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $inicio = $nuevaFecha->copy()->setTimeFromTimeString($horaInicio);

            $this->update([
                'fecha' => $nuevaFecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($servicio->duracion_minutos)->format('H:i'),
            ]);
        });
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function clienta(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'clienta_id');
    }

    /**
     * @return BelongsTo<Servicio, $this>
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }
}
