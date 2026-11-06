<?php

namespace Database\Seeders;

use App\Enums\DiaSemana;
use App\Enums\Rol;
use App\Models\Disponibilidad;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use RuntimeException;

class DisponibilidadSeeder extends Seeder
{
    /**
     * Disponibilidad horaria de ejemplo para desarrollo y pruebas manuales (RF-08).
     */
    public function run(): void
    {
        $administradora = Usuario::where('rol', Rol::Administradora)->first();

        if (! $administradora) {
            throw new RuntimeException(
                'No existe una administradora sembrada; corré AdministradoraSeeder primero.'
            );
        }

        $dias = [DiaSemana::Lunes, DiaSemana::Martes, DiaSemana::Miercoles, DiaSemana::Jueves, DiaSemana::Viernes];

        // TODO(ampliación multi-profesional): esta disponibilidad de ejemplo
        // (una sola profesional) se reemplaza por la de las 3 profesionales
        // reales en la tarea de seeders de esa ampliación.
        foreach ($dias as $dia) {
            Disponibilidad::updateOrCreate(
                ['profesional_id' => $administradora->id, 'dia_semana' => $dia],
                ['hora_inicio' => '09:00', 'hora_fin' => '18:00']
            );
        }
    }
}
