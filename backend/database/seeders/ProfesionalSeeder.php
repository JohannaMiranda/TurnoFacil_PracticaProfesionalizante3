<?php

namespace Database\Seeders;

use App\Enums\CategoriaServicio;
use App\Enums\Rol;
use App\Models\EspecialidadProfesional;
use App\Models\Turno;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use RuntimeException;

class ProfesionalSeeder extends Seeder
{
    /**
     * Profesionales reales del negocio (ampliación multi-profesional): cada
     * una con su propia cuenta de acceso (RF-M02) y sus especialidades
     * (RF-M01). El email/contraseña de cada una se leen de variables de
     * entorno — mismo motivo que AdministradoraSeeder: deben ser reales para
     * que la recuperación de contraseña (RF-18) sea funcional también para
     * este rol.
     */
    public function run(): void
    {
        $profesionales = [
            'cynthia' => [
                'nombre' => 'Cynthia',
                'apellido' => 'Miranda',
                'especialidades' => [CategoriaServicio::Unas],
            ],
            'doris' => [
                'nombre' => 'Doris',
                'apellido' => 'Miranda',
                'especialidades' => [CategoriaServicio::Unas, CategoriaServicio::PestanasCejas],
            ],
            'lelia' => [
                'nombre' => 'Lelia',
                'apellido' => 'Paz',
                'especialidades' => [CategoriaServicio::Unas],
            ],
        ];

        foreach ($profesionales as $clave => $datos) {
            $email = config("services.profesionales.{$clave}.email");
            $password = config("services.profesionales.{$clave}.password");

            if (blank($email) || blank($password)) {
                $var = strtoupper($clave);

                throw new RuntimeException(
                    "Definí PROFESIONAL_{$var}_EMAIL y PROFESIONAL_{$var}_PASSWORD en backend/.env ".
                    'antes de sembrar la base de datos (ver docs/roles-y-permisos.md).'
                );
            }

            $profesional = Usuario::updateOrCreate(
                ['email' => $email],
                [
                    'nombre' => $datos['nombre'],
                    'apellido' => $datos['apellido'],
                    'password' => $password,
                    'rol' => Rol::Profesional,
                ]
            );

            foreach ($datos['especialidades'] as $categoria) {
                EspecialidadProfesional::updateOrCreate([
                    'usuario_id' => $profesional->id,
                    'categoria' => $categoria,
                ]);
            }
        }

        // RNF-01: cualquier turno que ya exista sin profesional asignada
        // (sembrado antes de que existiera el rol Profesional) se asigna a
        // Cynthia Miranda por defecto, para no quedar sin dueña.
        $cynthia = Usuario::where('email', config('services.profesionales.cynthia.email'))->first();

        Turno::whereNull('profesional_id')->update(['profesional_id' => $cynthia->id]);
    }
}
