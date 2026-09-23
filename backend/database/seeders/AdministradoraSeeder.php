<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdministradoraSeeder extends Seeder
{
    /**
     * Siembra la única cuenta con rol administradora, según
     * docs/roles-y-permisos.md: el email debe ser real y configurable por
     * variable de entorno (nunca un valor de ejemplo fijo en este código),
     * para que la recuperación de contraseña (RF-18) sea funcional.
     */
    public function run(): void
    {
        $email = config('services.admin.email');
        $password = config('services.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException(
                'Definí ADMIN_EMAIL y ADMIN_PASSWORD en backend/.env antes de '.
                'sembrar la base de datos (ver docs/roles-y-permisos.md).'
            );
        }

        Usuario::updateOrCreate(
            ['email' => $email],
            [
                'nombre' => 'Administradora',
                'apellido' => 'TurnoFácil',
                'password' => $password,
                'rol' => Rol::Administradora,
            ]
        );
    }
}
