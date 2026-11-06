<?php

namespace Database\Factories;

use App\Enums\CategoriaServicio;
use App\Enums\DiaSemana;
use App\Models\Disponibilidad;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Disponibilidad>
 */
class DisponibilidadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profesional_id' => Usuario::factory()->administradora(),
            'dia_semana' => fake()->randomElement(DiaSemana::cases()),
            'categoria' => CategoriaServicio::Unas,
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ];
    }
}
