<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Combo;
use App\Models\Usuario;

class ComboPolicy
{
    /**
     * La administradora y las profesionales gestionan combos (RF-C01); una
     * clienta, no. Sin $combo se consulta la gestión en general.
     */
    public function gestionar(Usuario $usuario, ?Combo $combo = null): bool
    {
        return in_array($usuario->rol, [Rol::Administradora, Rol::Profesional], true);
    }
}
