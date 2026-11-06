<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdministradoraSeeder::class,
            // ProfesionalSeeder antes de ServicioSeeder/DisponibilidadSeeder:
            // ambos necesitan que las profesionales y sus especialidades ya
            // existan (ampliación multi-profesional).
            ProfesionalSeeder::class,
            ServicioSeeder::class,
            DisponibilidadSeeder::class,
        ]);
    }
}
