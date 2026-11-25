<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Usuario;

class ServicioPolicy
{
    /**
     * Solo la administradora gestiona el catálogo: alta, edición y baja de
     * servicios (RF-04 a RF-06). Sin $servicio se consulta la gestión en general.
     */
    public function gestionar(Usuario $usuario, ?Servicio $servicio = null): bool
    {
        return $usuario->rol === Rol::Administradora;
    }
}
