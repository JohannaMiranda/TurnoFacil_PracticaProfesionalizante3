<?php

namespace Database\Seeders;

use App\Enums\CategoriaServicio;
use App\Enums\DiaSemana;
use App\Models\Disponibilidad;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use RuntimeException;

class DisponibilidadSeeder extends Seeder
{
    /**
     * Horario de atención de cada profesional (RF-D01/RF-D02).
     *
     * El horario 09:00-18:00 no está especificado en el documento de
     * requerimientos para ninguna profesional (solo da días y categoría por
     * día); se usa como valor razonable, igual que ya se hacía antes de esta
     * ampliación con la única administradora/profesional.
     */
    public function run(): void
    {
        $doris = $this->profesional('doris');

        // Doris alterna categoría por día (RF-D02): lunes/miércoles/viernes
        // uñas, martes/jueves/sábado pestañas y cejas. Solo el lunes admite
        // combos mixtos (RF-C06); el miércoles, solo combos de una misma
        // categoría.
        $this->franja($doris, DiaSemana::Lunes, CategoriaServicio::Unas, permiteComboMixto: true);
        $this->franja($doris, DiaSemana::Martes, CategoriaServicio::PestanasCejas);
        $this->franja($doris, DiaSemana::Miercoles, CategoriaServicio::Unas);
        $this->franja($doris, DiaSemana::Jueves, CategoriaServicio::PestanasCejas);
        $this->franja($doris, DiaSemana::Viernes, CategoriaServicio::Unas);
        $this->franja($doris, DiaSemana::Sabado, CategoriaServicio::PestanasCejas);

        // Cynthia y Lelia: el documento de requerimientos deja sus horarios
        // "pendientes por definir" (solo dice "lunes a sábado"); se usa el
        // mismo horario de uñas que Doris como placeholder hasta confirmarlo
        // (ver docs/decisiones.md).
        foreach (['cynthia', 'lelia'] as $clave) {
            $profesional = $this->profesional($clave);

            foreach ([DiaSemana::Lunes, DiaSemana::Martes, DiaSemana::Miercoles, DiaSemana::Jueves, DiaSemana::Viernes, DiaSemana::Sabado] as $dia) {
                $this->franja($profesional, $dia, CategoriaServicio::Unas);
            }
        }
    }

    private function profesional(string $clave): Usuario
    {
        $email = config("services.profesionales.{$clave}.email");
        $profesional = Usuario::where('email', $email)->first();

        if (! $profesional) {
            throw new RuntimeException(
                "No existe la profesional '{$clave}' sembrada; corré ProfesionalSeeder primero."
            );
        }

        return $profesional;
    }

    private function franja(
        Usuario $profesional,
        DiaSemana $dia,
        CategoriaServicio $categoria,
        bool $permiteComboMixto = false,
    ): void {
        Disponibilidad::updateOrCreate(
            ['profesional_id' => $profesional->id, 'dia_semana' => $dia],
            [
                'categoria' => $categoria,
                'permite_combo_mixto' => $permiteComboMixto,
                'hora_inicio' => '09:00',
                'hora_fin' => '18:00',
            ]
        );
    }
}
