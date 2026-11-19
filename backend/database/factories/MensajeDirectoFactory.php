<?php

namespace Database\Factories;

use App\Models\MensajeDirecto;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MensajeDirecto>
 */
class MensajeDirectoFactory extends Factory
{
    /**
     * Por defecto escribe la clienta. Para que escriba la profesional se usa
     * `->deLaProfesional()`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clienta_id' => Usuario::factory(),
            'profesional_id' => Usuario::factory()->profesional(),
            'autor_id' => fn (array $atributos) => $atributos['clienta_id'],
            'texto' => fake()->sentence(),
            'leido_en' => null,
        ];
    }

    /**
     * El mensaje lo escribió la profesional.
     */
    public function deLaProfesional(): static
    {
        // Se resuelve al final, con la profesional ya definida (la de los
        // valores que se pasen a create(), no la que genera por defecto).
        return $this->state([
            'autor_id' => fn (array $atributos) => $atributos['profesional_id'],
        ]);
    }

    /**
     * El mensaje ya fue leído por la otra persona.
     */
    public function leido(): static
    {
        return $this->state(fn () => [
            'leido_en' => now(),
        ]);
    }
}
