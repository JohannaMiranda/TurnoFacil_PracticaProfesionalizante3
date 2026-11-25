<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Usuario;

/**
 * Autorización de la gestión de profesionales. Se registra para el modelo
 * Usuario en AppServiceProvider: el sujeto de la acción es una usuaria con
 * rol profesional.
 */
class ProfesionalPolicy
{
    /**
     * Solo la administradora da de alta, edita y da de baja a las profesionales (RF-M01 a RF-M04).
     * Sin $profesional se consulta la gestión en general.
     */
    public function gestionar(Usuario $usuario, ?Usuario $profesional = null): bool
    {
        return $usuario->rol === Rol::Administradora;
    }
}
