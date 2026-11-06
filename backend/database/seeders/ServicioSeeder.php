<?php

namespace Database\Seeders;

use App\Enums\CategoriaServicio;
use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    /**
     * Catálogo real del negocio (RF-S02), secciones 3.1 y 3.2 del documento
     * de requerimientos de la ampliación multi-profesional. "A domicilio"
     * tiene una fila por categoría porque el precio difiere entre ambas
     * ($2.000 uñas, $4.000 pestañas y cejas); el recargo de "servicio ajeno"
     * no es una fila de catálogo, se carga directo en el turno
     * (`turnos.recargo_servicio_ajeno`, ver RF-R05).
     */
    public function run(): void
    {
        $servicios = [
            // Categoría Uñas (sección 3.1)
            ['nombre' => 'Semipermanente', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 45, 'duracion_max' => 60, 'es_adicional' => false, 'precio' => 16000],
            ['nombre' => 'Kapping gel', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 60, 'duracion_max' => 75, 'es_adicional' => false, 'precio' => 18000],
            ['nombre' => 'Soft gel', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 90, 'duracion_max' => 120, 'es_adicional' => false, 'precio' => 20000],
            ['nombre' => 'Nail art en dos uñas', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 15, 'duracion_max' => 40, 'es_adicional' => true, 'precio' => 2000],
            ['nombre' => 'Nail art en todas las uñas', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 15, 'duracion_max' => 40, 'es_adicional' => true, 'precio' => 3000],
            ['nombre' => 'Piedrería en dos uñas', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 15, 'duracion_max' => 40, 'es_adicional' => true, 'precio' => 1000],
            ['nombre' => 'Piedrería en todas las uñas', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 15, 'duracion_max' => 40, 'es_adicional' => true, 'precio' => 2500],
            ['nombre' => 'Retirado de semipermanente', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 20, 'duracion_max' => 30, 'es_adicional' => false, 'precio' => 3000],
            ['nombre' => 'Retirado de kapping gel', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 20, 'duracion_max' => 30, 'es_adicional' => false, 'precio' => 3000],
            ['nombre' => 'Retirado de soft gel', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 20, 'duracion_max' => 30, 'es_adicional' => false, 'precio' => 4000],
            ['nombre' => 'A domicilio (uñas)', 'categoria' => CategoriaServicio::Unas, 'duracion_min' => 30, 'duracion_max' => 30, 'es_adicional' => true, 'precio' => 2000],

            // Categoría Pestañas y cejas (sección 3.2)
            ['nombre' => 'Extensiones pelo por pelo - Clásicas', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 90, 'duracion_max' => 120, 'es_adicional' => false, 'precio' => 22000],
            ['nombre' => 'Extensiones pelo por pelo - Híbridas', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 120, 'duracion_max' => 120, 'es_adicional' => false, 'precio' => 25000],
            ['nombre' => 'Extensiones pelo por pelo - Volumen', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 120, 'duracion_max' => 150, 'es_adicional' => false, 'precio' => 35000],
            ['nombre' => 'Lifting de pestañas', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 45, 'duracion_max' => 60, 'es_adicional' => false, 'precio' => 26000],
            ['nombre' => 'Perfilado o diseño de cejas', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 20, 'duracion_max' => 30, 'es_adicional' => false, 'precio' => 14000],
            ['nombre' => 'Laminado de cejas', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 45, 'duracion_max' => 60, 'es_adicional' => false, 'precio' => 16000],
            ['nombre' => 'Henna o tinte', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 30, 'duracion_max' => 40, 'es_adicional' => false, 'precio' => 24000],
            ['nombre' => 'Retirado de extensiones', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 15, 'duracion_max' => 30, 'es_adicional' => false, 'precio' => 5000],
            ['nombre' => 'A domicilio (pestañas y cejas)', 'categoria' => CategoriaServicio::PestanasCejas, 'duracion_min' => 30, 'duracion_max' => 30, 'es_adicional' => true, 'precio' => 4000],
        ];

        foreach ($servicios as $servicio) {
            Servicio::updateOrCreate(['nombre' => $servicio['nombre']], $servicio);
        }

        $this->asignarServiciosPorEspecialidad();
    }

    /**
     * Cada profesional ofrece todos los servicios de las categorías que
     * atiende (RF-M05): no todas ofrecen lo mismo — Cynthia y Lelia solo
     * uñas, Doris ambas categorías.
     */
    private function asignarServiciosPorEspecialidad(): void
    {
        Usuario::where('rol', Rol::Profesional)->with('especialidades')->get()
            ->each(function (Usuario $profesional) {
                $categorias = $profesional->especialidades->pluck('categoria');

                $servicios = Servicio::whereIn('categoria', $categorias)->pluck('id');

                $profesional->serviciosOfrecidos()->sync($servicios);
            });
    }
}
