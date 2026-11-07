<?php

namespace App\Models;

use App\Enums\Rol;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nombre', 'apellido', 'email', 'telefono', 'password', 'rol', 'activo', 'chat_visto_en'])]
#[Hidden(['password'])]
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rol' => Rol::class,
            'activo' => 'boolean',
            'chat_visto_en' => 'datetime',
        ];
    }

    /**
     * Usuarios con rol Profesional (manicurista y/o lashista).
     */
    #[Scope]
    protected function profesionales(Builder $query): Builder
    {
        return $query->where('rol', Rol::Profesional);
    }

    /**
     * Franjas de disponibilidad que definió esta profesional.
     *
     * @return HasMany<Disponibilidad, $this>
     */
    public function disponibilidades(): HasMany
    {
        return $this->hasMany(Disponibilidad::class, 'profesional_id');
    }

    /**
     * Categorías que atiende esta profesional (uñas, pestañas y cejas, o
     * ambas — caso de Doris Miranda).
     *
     * @return HasMany<EspecialidadProfesional, $this>
     */
    public function especialidades(): HasMany
    {
        return $this->hasMany(EspecialidadProfesional::class, 'usuario_id');
    }

    /**
     * Servicios que esta profesional ofrece (RF-M05).
     *
     * @return BelongsToMany<Servicio, $this>
     */
    public function serviciosOfrecidos(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'profesional_servicio', 'usuario_id', 'servicio_id');
    }

    /**
     * Turnos reservados por esta usuaria (solo rol clienta).
     *
     * @return HasMany<Turno, $this>
     */
    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class, 'clienta_id');
    }

    /**
     * Turnos que esta profesional atiende (solo rol Profesional).
     *
     * @return HasMany<Turno, $this>
     */
    public function turnosComoProfesional(): HasMany
    {
        return $this->hasMany(Turno::class, 'profesional_id');
    }

    /**
     * Mensajes que esta usuaria escribió en el chat interno (RF-CH01; solo
     * administradora o profesional, nunca clienta).
     *
     * @return HasMany<Mensaje, $this>
     */
    public function mensajes(): HasMany
    {
        return $this->hasMany(Mensaje::class, 'usuario_id');
    }
}
