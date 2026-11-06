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
        // TODO(ampliación multi-profesional): este catálogo de ejemplo se
        // reemplaza por el real (secciones 3.1/3.2 del documento de
        // requerimientos) en la tarea de seeders de esa ampliación.
        $servicios = [
            ['nombre' => 'Esmaltado tradicional', 'duracion_min' => 30, 'duracion_max' => 30, 'precio' => 3500],
            ['nombre' => 'Esmaltado semipermanente', 'duracion_min' => 60, 'duracion_max' => 60, 'precio' => 6500],
            ['nombre' => 'Manicura spa', 'duracion_min' => 45, 'duracion_max' => 45, 'precio' => 5000],
            ['nombre' => 'Uñas esculpidas', 'duracion_min' => 90, 'duracion_max' => 90, 'precio' => 12000],
        ];

        foreach ($servicios as $servicio) {
            Servicio::updateOrCreate(['nombre' => $servicio['nombre']], $servicio);
        }
    }
}
