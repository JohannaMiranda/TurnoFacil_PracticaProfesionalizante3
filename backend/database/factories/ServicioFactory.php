<?php

namespace Database\Factories;

use App\Enums\CategoriaServicio;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servicio>
 */
class ServicioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $duracion = fake()->randomElement([30, 45, 60, 90]);

        return [
            'nombre' => fake()->unique()->words(2, true),
            'categoria' => CategoriaServicio::Unas,
            'duracion_min' => $duracion,
            'duracion_max' => $duracion,
            'es_adicional' => false,
            'precio' => fake()->randomFloat(2, 1000, 15000),
            'activo' => true,
        ];
    }

    /**
     * Indicate that the service was logically deactivated (RF-06).
     */
    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }
}
