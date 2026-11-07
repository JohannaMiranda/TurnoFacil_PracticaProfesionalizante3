<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Baja lógica de profesionales (RF-M04). Se agrega a `usuarios` en vez de
        // a una tabla "profesionales" separada: el proyecto ya usa una única
        // tabla para todos los roles (ver docs/03_modelo_de_datos.md, sección 1),
        // así que una profesional desactivada es, simplemente, un usuario con
        // `activo = false`.
        Schema::table('usuarios', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
