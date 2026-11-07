<?php

namespace Database\Factories;

use App\Enums\EstadoTurno;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Turno>
 */
class TurnoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $horaInicio = fake()->randomElement(['09:00', '10:00', '11:00', '14:00', '15:00']);
        $duracionMinutos = fake()->randomElement([30, 45, 60]);
        $precio = fake()->randomFloat(2, 1000, 15000);

        return [
            'clienta_id' => Usuario::factory(),
            'profesional_id' => Usuario::factory()->administradora(),
            'servicio_id' => Servicio::factory([
                'duracion_min' => $duracionMinutos,
                'duracion_max' => $duracionMinutos,
                'precio' => $precio,
            ]),
            'fecha' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'hora_inicio' => $horaInicio,
            'hora_fin' => Carbon::createFromFormat('H:i', $horaInicio)->addMinutes($duracionMinutos)->format('H:i'),
            'precio_servicio' => $precio,
            'precio_total' => $precio,
            'duracion_total' => $duracionMinutos,
            'estado' => EstadoTurno::Pendiente,
        ];
    }
}
