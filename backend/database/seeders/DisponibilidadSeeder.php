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
     * Horario real de las tres profesionales (RF-D01 a RF-D03): lunes a
     * sábado, dos turnos por día (8 a 12 y 14 a 20), con excepciones
     * puntuales. Lunes y miércoles son días "solo combos" (RF nuevo de la
     * ampliación, segundo documento de requerimientos): no se reservan
     * servicios sueltos esos días, solo combos — el lunes, exclusivamente
     * combos mixtos (uñas + pestañas y cejas a la vez, ver
     * `docs/decisiones.md`); el miércoles, solo combos de uñas.
     */
    public function run(): void
    {
        $cynthia = $this->profesional('cynthia');
        $doris = $this->profesional('doris');
        $lelia = $this->profesional('lelia');

        // Borra cualquier franja sembrada por una corrida anterior de este
        // seeder (p. ej. el horario de un solo turno por día que se usaba
        // antes de este reseteo) para no dejar filas viejas huérfanas: el
        // `updateOrCreate` de abajo matchea por (profesional_id, dia_semana,
        // hora_inicio), y las horas de inicio cambiaron.
        Disponibilidad::whereIn('profesional_id', [$cynthia->id, $doris->id, $lelia->id])->delete();

        // Cynthia y Lelia: solo uñas. Lunes descansan medio día cada una
        // (Cynthia la mañana, Lelia la tarde) — la mitad que trabajan ese
        // día es la que arma la pareja del combo mixto con Doris.
        $this->franja($cynthia, DiaSemana::Lunes, 'tarde', CategoriaServicio::Unas, soloCombos: true, permiteComboMixto: true);
        $this->franjaCompleta($cynthia, DiaSemana::Martes, CategoriaServicio::Unas);
        $this->franjaCompleta($cynthia, DiaSemana::Miercoles, CategoriaServicio::Unas, soloCombos: true);
        $this->franjaCompleta($cynthia, DiaSemana::Jueves, CategoriaServicio::Unas);
        $this->franjaCompleta($cynthia, DiaSemana::Viernes, CategoriaServicio::Unas);
        $this->franjaCompleta($cynthia, DiaSemana::Sabado, CategoriaServicio::Unas);

        $this->franja($lelia, DiaSemana::Lunes, 'manana', CategoriaServicio::Unas, soloCombos: true, permiteComboMixto: true);
        $this->franjaCompleta($lelia, DiaSemana::Martes, CategoriaServicio::Unas);
        $this->franjaCompleta($lelia, DiaSemana::Miercoles, CategoriaServicio::Unas, soloCombos: true);
        $this->franjaCompleta($lelia, DiaSemana::Jueves, CategoriaServicio::Unas);
        $this->franjaCompleta($lelia, DiaSemana::Viernes, CategoriaServicio::Unas);
        $this->franjaCompleta($lelia, DiaSemana::Sabado, CategoriaServicio::Unas);

        // Doris: uñas y pestañas y cejas, alternadas por día. El lunes
        // atiende pestañas y cejas, pero solo dentro de combos mixtos (no
        // hay pestañas sueltas ni combo de pestañas solo ese día). El
        // miércoles no atiende por la mañana, y por la tarde hace uñas (el
        // tercer combo de uñas de esa franja, junto a Cynthia y Lelia).
        $this->franjaCompleta($doris, DiaSemana::Lunes, CategoriaServicio::PestanasCejas, soloCombos: true, permiteComboMixto: true);
        $this->franjaCompleta($doris, DiaSemana::Martes, CategoriaServicio::PestanasCejas);
        $this->franja($doris, DiaSemana::Miercoles, 'tarde', CategoriaServicio::Unas, soloCombos: true);
        $this->franjaCompleta($doris, DiaSemana::Jueves, CategoriaServicio::PestanasCejas);
        $this->franjaCompleta($doris, DiaSemana::Viernes, CategoriaServicio::Unas);
        $this->franjaCompleta($doris, DiaSemana::Sabado, CategoriaServicio::PestanasCejas);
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

    /**
     * Ambos turnos del día (8 a 12 y 14 a 20), misma categoría y flags.
     */
    private function franjaCompleta(
        Usuario $profesional,
        DiaSemana $dia,
        CategoriaServicio $categoria,
        bool $soloCombos = false,
        bool $permiteComboMixto = false,
    ): void {
        $this->franja($profesional, $dia, 'manana', $categoria, $soloCombos, $permiteComboMixto);
        $this->franja($profesional, $dia, 'tarde', $categoria, $soloCombos, $permiteComboMixto);
    }

    /**
     * @param  'manana'|'tarde'  $turno
     */
    private function franja(
        Usuario $profesional,
        DiaSemana $dia,
        string $turno,
        CategoriaServicio $categoria,
        bool $soloCombos = false,
        bool $permiteComboMixto = false,
    ): void {
        [$horaInicio, $horaFin] = $turno === 'manana' ? ['08:00', '12:00'] : ['14:00', '20:00'];

        Disponibilidad::updateOrCreate(
            ['profesional_id' => $profesional->id, 'dia_semana' => $dia, 'hora_inicio' => $horaInicio],
            [
                'hora_fin' => $horaFin,
                'categoria' => $categoria,
                'solo_combos' => $soloCombos,
                'permite_combo_mixto' => $permiteComboMixto,
            ]
        );
    }
}
