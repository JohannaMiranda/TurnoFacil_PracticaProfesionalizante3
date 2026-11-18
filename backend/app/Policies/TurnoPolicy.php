<?php

namespace App\Policies;

use App\Models\Turno;
use App\Models\Usuario;

class TurnoPolicy
{
    /**
     * Una clienta solo ve, reprograma y cancela sus propios turnos (RF-11, RF-12).
     */
    public function gestionar(Usuario $usuario, Turno $turno): bool
    {
        return $turno->clienta_id === $usuario->id;
    }
}
