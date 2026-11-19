<?php

namespace App\Models;

use App\Enums\DiaSemana;
use App\Enums\EstadoTurno;
use App\Observers\TurnoObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'clienta_id',
    'profesional_id',
    'servicio_id',
    'combo_id',
    'fecha',
    'hora_inicio',
    'hora_fin',
    'precio_servicio',
    'a_domicilio',
    'direccion',
    'servicio_ajeno',
    'recargo_servicio_ajeno',
    'precio_total',
    'duracion_total',
    'estado',
    'motivo_cancelacion',
    'pagado_en',
    'mp_payment_id',
])]
#[ObservedBy(TurnoObserver::class)]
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
            'a_domicilio' => 'boolean',
            'servicio_ajeno' => 'boolean',
            'recargo_servicio_ajeno' => 'decimal:2',
            'precio_total' => 'decimal:2',
            'duracion_total' => 'integer',
            'estado' => EstadoTurno::class,
            'pagado_en' => 'datetime',
        ];
    }

    /**
     * Turnos que atiende esta profesional (RF-P01): los que tienen su
     * `profesional_id`, o los de un combo mixto donde atiende la otra
     * categoría (registrado en `turno_servicio.profesional_id`, no en la
     * única FK de `turnos` — ver RF-C06). Sin el segundo caso, a una de las
     * dos profesionales de un combo mixto le faltaría ese turno en su propia
     * agenda.
     */
    #[Scope]
    protected function deProfesional(Builder $query, Usuario $profesional): Builder
    {
        return $query->where(fn ($consulta) => $consulta
            ->where('profesional_id', $profesional->id)
            ->orWhereHas('adicionales', fn ($sub) => $sub->where('profesional_id', $profesional->id))
        );
    }

    /**
     * Inicios de turno libres para reservar un servicio en una fecha (RF-09):
     * el bloque completo cabe en una franja de atención del día y no se
     * superpone con un turno vigente (pendiente o confirmado) de la misma
     * profesional (dos profesionales distintas sí pueden compartir horario,
     * RF-T01). El turno $excluido, si se indica, no bloquea horarios (se usa
     * al reprogramarlo).
     *
     * $profesional es opcional por retrocompatibilidad con llamadas previas a
     * la ampliación multi-profesional (sin filtrar por profesional). $duracionMinutos,
     * si se indica, remplaza la duración del servicio principal — la reserva
     * la usa para validar el bloque completo (principal + adicionales, RF-S03)
     * en vez de solo el principal, que es lo que se muestra en la grilla de
     * horarios antes de elegir adicionales (ver docs/decisiones.md).
     *
     * @return list<string>
     */
    public static function horariosLibres(
        Servicio $servicio,
        Carbon $fecha,
        ?Turno $excluido = null,
        ?Usuario $profesional = null,
        ?int $duracionMinutos = null,
    ): array {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];
        $duracion = $duracionMinutos ?? $servicio->duracion_max;

        // 'solo_combos': lunes y miércoles no admiten servicios sueltos, solo
        // combos (se reservan vía horariosLibresParaCombo()/
        // horariosLibresParaComboMixto(), que no aplican este filtro).
        $franjas = Disponibilidad::where('dia_semana', $dia)
            ->where('categoria', $servicio->categoria)
            ->where('solo_combos', false)
            ->when($profesional, fn ($consulta) => $consulta->where('profesional_id', $profesional->id))
            ->get(['hora_inicio', 'hora_fin']);

        $turnosVigentes = $profesional
            ? self::turnosVigentesDe($profesional, $fecha, $excluido)
            : self::where('fecha', $fecha->toDateString())
                ->whereIn('estado', [EstadoTurno::Pendiente, EstadoTurno::Confirmado])
                ->when($excluido, fn ($consulta) => $consulta->whereKeyNot($excluido->id))
                ->get(['id', 'hora_inicio', 'hora_fin']);

        return self::calcularHorariosLibres($franjas, $turnosVigentes, $duracion, $fecha);
    }

    /**
     * Inicios de turno libres para reservar un combo de una sola categoría
     * (RF-C03, RF-C04): usa la duración fija del combo (no se suma la de
     * cada servicio por separado). Excluye los días "solo combo mixto"
     * (`permite_combo_mixto = true`, p. ej. el lunes de Cynthia/Lelia): esas
     * franjas solo se ofrecen para un combo mixto, nunca para uno de una
     * sola categoría (ver horariosLibresParaComboMixto()). Para un combo que
     * mezcla categorías, usar ese otro método en su lugar.
     *
     * @return list<string>
     */
    public static function horariosLibresParaCombo(
        Combo $combo,
        Carbon $fecha,
        Usuario $profesional,
        ?Turno $excluido = null,
    ): array {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];
        $categoria = $combo->servicios->pluck('categoria')->unique()->sole();

        $franjas = Disponibilidad::where('profesional_id', $profesional->id)
            ->where('dia_semana', $dia)
            ->where('categoria', $categoria)
            ->where('permite_combo_mixto', false)
            ->get(['hora_inicio', 'hora_fin']);

        $turnosVigentes = self::turnosVigentesDe($profesional, $fecha, $excluido);

        return self::calcularHorariosLibres($franjas, $turnosVigentes, $combo->duracion_minutos, $fecha);
    }

    /**
     * Inicios de turno libres para reservar un combo mixto (uñas + pestañas
     * y cejas a la vez, RF-C06): lo atienden dos profesionales distintas al
     * mismo tiempo sobre un único turno, una por categoría — solo se ofrece
     * un horario si ambas lo tienen libre. Intersección de los horarios
     * libres de cada una, calculados con sus propias franjas
     * `permite_combo_mixto = true` del día.
     *
     * @return list<string>
     */
    public static function horariosLibresParaComboMixto(
        Combo $combo,
        Carbon $fecha,
        Usuario $profesionalA,
        Usuario $profesionalB,
        ?Turno $excluido = null,
    ): array {
        $horariosA = self::horariosLibresParaComboMixtoDeUna($combo, $fecha, $profesionalA, $excluido);
        $horariosB = self::horariosLibresParaComboMixtoDeUna($combo, $fecha, $profesionalB, $excluido);

        return array_values(array_intersect($horariosA, $horariosB));
    }

    /**
     * @return list<string>
     */
    private static function horariosLibresParaComboMixtoDeUna(
        Combo $combo,
        Carbon $fecha,
        Usuario $profesional,
        ?Turno $excluido,
    ): array {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];

        $franjas = Disponibilidad::where('profesional_id', $profesional->id)
            ->where('dia_semana', $dia)
            ->where('permite_combo_mixto', true)
            ->get(['hora_inicio', 'hora_fin']);

        $turnosVigentes = self::turnosVigentesDe($profesional, $fecha, $excluido);

        return self::calcularHorariosLibres($franjas, $turnosVigentes, $combo->duracion_minutos, $fecha);
    }

    /**
     * Turnos vigentes (pendientes o confirmados) que ocupan la agenda de una
     * profesional en una fecha: los que atiende como `profesional_id` del
     * turno, o los de un combo mixto donde atiende la otra categoría
     * (registrado en `turno_servicio.profesional_id`, no en la única FK de
     * `turnos` — ver RF-C06 y docs/decisiones.md).
     *
     * @return Collection<int, Turno>
     */
    private static function turnosVigentesDe(Usuario $profesional, Carbon $fecha, ?Turno $excluido = null): Collection
    {
        return self::where('fecha', $fecha->toDateString())
            ->whereIn('estado', [EstadoTurno::Pendiente, EstadoTurno::Confirmado])
            ->when($excluido, fn ($consulta) => $consulta->whereKeyNot($excluido->id))
            ->where(fn ($consulta) => $consulta
                ->where('profesional_id', $profesional->id)
                ->orWhereHas('adicionales', fn ($sub) => $sub->where('profesional_id', $profesional->id))
            )
            ->get(['id', 'hora_inicio', 'hora_fin']);
    }

    /**
     * Lógica común de cálculo de horarios libres: un bloque de $duracion
     * minutos cabe en alguna franja y no se superpone con ningún turno
     * vigente.
     *
     * @param  Collection<int, Disponibilidad>  $franjas
     * @param  Collection<int, Turno>  $turnosVigentes
     * @return list<string>
     */
    private static function calcularHorariosLibres(Collection $franjas, Collection $turnosVigentes, int $duracion, Carbon $fecha): array
    {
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
     * (RF-10, RF-11, RF-12). $profesional es opcional por el mismo motivo que en
     * horariosLibres(): mientras el flujo de reserva no pida elegir profesional,
     * bloquea las franjas de todas (comportamiento sin cambios respecto de antes
     * de esta ampliación).
     */
    public static function bloquearAgenda(Carbon $fecha, ?Usuario $profesional = null): void
    {
        $dia = DiaSemana::cases()[$fecha->dayOfWeekIso - 1];

        Disponibilidad::where('dia_semana', $dia)
            ->when($profesional, fn ($consulta) => $consulta->where('profesional_id', $profesional->id))
            ->lockForUpdate()
            ->get(['id']);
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
     * Se puede pagar online (Mercado Pago) un turno activo, con precio y sin pago previo.
     */
    public function puedePagarseOnline(): bool
    {
        return $this->estaActivo()
            && $this->pagado_en === null
            && (float) $this->precio_total > 0;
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
     * Nombre con el que se muestra el turno: el del combo si es una reserva
     * de combo (RF-C04), o el del servicio. Un turno de combo guarda en
     * servicio_id solo un servicio de referencia, así que mostrar ese nombre
     * confundiría el combo con un servicio suelto.
     */
    public function nombreParaMostrar(): string
    {
        return $this->combo_id ? $this->combo->nombre : $this->servicio->nombre;
    }

    /**
     * Duración que bloquea el turno en la agenda: la fija del combo, o la
     * total del servicio con sus adicionales.
     */
    public function duracionParaMostrar(): int
    {
        return $this->combo_id
            ? $this->combo->duracion_minutos
            : ($this->duracion_total ?? $this->servicio->duracion_max);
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
     * Horarios libres para reprogramar este turno a una nueva fecha,
     * respetando qué tipo de turno es: combo mixto (intersección con la
     * otra profesional, RF-C06), combo de una sola categoría, o servicio
     * suelto. Usado tanto al reprogramar de verdad (reprogramarA()) como en
     * la pantalla previa que solo muestra los horarios disponibles.
     *
     * @return list<string>
     */
    public function horariosLibresParaReprogramar(Carbon $nuevaFecha): array
    {
        $otraProfesional = $this->otraProfesionalDeComboMixto();

        return match (true) {
            $otraProfesional !== null => self::horariosLibresParaComboMixto($this->combo, $nuevaFecha, $this->profesional, $otraProfesional, $this),
            $this->combo_id !== null => self::horariosLibresParaCombo($this->combo, $nuevaFecha, $this->profesional, $this),
            default => self::horariosLibres($this->servicio, $nuevaFecha, $this, $this->profesional, $this->duracion_total ?? $this->servicio->duracion_max),
        };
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
            // Un turno de combo mixto lo atienden dos profesionales a la vez
            // (RF-C06): hay que bloquear y comprobar la disponibilidad de
            // las dos, siempre en el mismo orden (por id) para no generar un
            // deadlock cruzado con otra reprogramación/reserva concurrente.
            $otraProfesional = $this->otraProfesionalDeComboMixto();

            collect([$this->profesional, $otraProfesional])
                ->filter()
                ->sortBy('id')
                ->each(fn (Usuario $profesional) => self::bloquearAgenda($nuevaFecha, $profesional));

            $this->bloquearFila();

            if (! $this->estaActivo()) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'Solo se pueden reprogramar turnos pendientes o confirmados.',
                ]);
            }

            if ($validarAdicional) {
                $validarAdicional($this);
            }

            // $this->duracion_total ya incluye los adicionales elegidos al
            // reservar (RF-S03), o la duración fija del combo (RF-C03); se
            // mantiene al reprogramar, no se recalcula.
            $duracion = $this->duracion_total ?? $this->servicio->duracion_max;

            if (! in_array($horaInicio, $this->horariosLibresParaReprogramar($nuevaFecha), true)) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $inicio = $nuevaFecha->copy()->setTimeFromTimeString($horaInicio);

            $this->update([
                'fecha' => $nuevaFecha->toDateString(),
                'hora_inicio' => $inicio->format('H:i'),
                'hora_fin' => $inicio->copy()->addMinutes($duracion)->format('H:i'),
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

    /**
     * Profesional que atiende este turno.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'profesional_id');
    }

    /**
     * Combo reservado en este turno, si corresponde (RF-C04).
     *
     * @return BelongsTo<Combo, $this>
     */
    public function combo(): BelongsTo
    {
        return $this->belongsTo(Combo::class);
    }

    /**
     * Servicios adicionales sumados a este turno (nail art, piedrería,
     * retirado, a domicilio, etc. — RF-S03, RF-S06), con su precio al momento
     * de la reserva.
     *
     * @return HasMany<TurnoServicio, $this>
     */
    public function adicionales(): HasMany
    {
        return $this->hasMany(TurnoServicio::class);
    }

    /**
     * La otra profesional de un combo mixto (RF-C06), si este turno es uno:
     * `turnos.profesional_id` guarda una sola (la de menor id, por
     * convención — ver TurnoController::reservarComboMixto()), la otra
     * queda registrada en `turno_servicio.profesional_id`. Devuelve `null`
     * si el turno no es de un combo mixto.
     */
    public function otraProfesionalDeComboMixto(): ?Usuario
    {
        if (! $this->combo_id) {
            return null;
        }

        $this->loadMissing(['combo.servicios', 'adicionales.profesional']);

        if (! $this->combo->esMixto()) {
            return null;
        }

        return $this->adicionales
            ->pluck('profesional')
            ->filter()
            ->first(fn (Usuario $profesional) => $profesional->id !== $this->profesional_id);
    }

    /**
     * Si esta profesional atiende este turno (RF-P01, RF-P04): como
     * `profesional_id` del turno, o como la otra profesional de un combo
     * mixto (ver otraProfesionalDeComboMixto()). Base del chequeo de
     * autorización del panel propio — ver abort_unless() en
     * ProfesionalTurnoController.
     */
    public function perteneceA(Usuario $profesional): bool
    {
        return $this->profesional_id === $profesional->id
            || $this->otraProfesionalDeComboMixto()?->id === $profesional->id;
    }
}
