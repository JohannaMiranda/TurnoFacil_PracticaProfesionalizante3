<?php

namespace App\Enums;

enum EstadoTurno: string
{
    case Pendiente = 'pendiente';
    case Confirmado = 'confirmado';
    case Cancelado = 'cancelado';
    case Atendido = 'atendido';
}
