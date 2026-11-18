<?php

namespace App\Observers;

use App\Models\Turno;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Registra cada cambio de estado de un turno (confirmar, atender, cancelar),
 * sin importar quién lo hizo ni desde qué controlador: queda un rastro de
 * auditoría en el log de la aplicación.
 */
class TurnoObserver
{
    /**
     * Se ejecuta después de actualizar un turno; solo actúa si cambió el estado.
     */
    public function updated(Turno $turno): void
    {
        if (! $turno->wasChanged('estado')) {
            return;
        }

        Log::info('Cambio de estado de turno', [
            'turno_id' => $turno->id,
            'clienta_id' => $turno->clienta_id,
            'profesional_id' => $turno->profesional_id,
            'estado_anterior' => $turno->getOriginal('estado')?->value,
            'estado_nuevo' => $turno->estado->value,
            'usuario_id' => Auth::id(),
        ]);
    }
}
