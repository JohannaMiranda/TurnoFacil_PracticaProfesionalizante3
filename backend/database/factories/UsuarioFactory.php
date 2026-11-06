<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->firstName(),
            'apellido' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->phoneNumber(),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => Rol::Clienta,
        ];
    }

    /**
     * Indicate that the user is the administradora.
     */
    public function administradora(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => Rol::Administradora,
        ]);
    }

    /**
     * Indicate that the user is a profesional (manicurista/lashista).
     */
    public function profesional(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => Rol::Profesional,
        ]);
    }
}
