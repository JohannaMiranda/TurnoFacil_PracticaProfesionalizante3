<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    /**
     * Catálogo inicial de ejemplo para desarrollo y pruebas manuales (RF-04/RF-07).
     */
    public function run(): void
    {
        $servicios = [
            ['nombre' => 'Esmaltado tradicional', 'duracion_minutos' => 30, 'precio' => 3500],
            ['nombre' => 'Esmaltado semipermanente', 'duracion_minutos' => 60, 'precio' => 6500],
            ['nombre' => 'Manicura spa', 'duracion_minutos' => 45, 'precio' => 5000],
            ['nombre' => 'Uñas esculpidas', 'duracion_minutos' => 90, 'precio' => 12000],
        ];

        foreach ($servicios as $servicio) {
            Servicio::updateOrCreate(['nombre' => $servicio['nombre']], $servicio);
        }
    }
}
