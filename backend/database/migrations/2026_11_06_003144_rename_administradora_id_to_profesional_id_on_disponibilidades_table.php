<?php

use App\Enums\CategoriaServicio;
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
        // `administradora_id` asumía una única profesional (la administradora
        // misma); ahora cualquier usuaria con rol Profesional puede tener sus
        // propias franjas, así que la columna pasa a llamarse `profesional_id`
        // (mismo FK a `usuarios`, sin tocar los datos existentes).
        Schema::table('disponibilidades', function (Blueprint $table) {
            $table->renameColumn('administradora_id', 'profesional_id');
        });

        Schema::table('disponibilidades', function (Blueprint $table) {
            // Las franjas existentes (de la única administradora/profesional
            // de hasta ahora) quedan como categoría "uñas" por defecto: es la
            // categoría con la que arrancó el negocio.
            $table->enum('categoria', array_column(CategoriaServicio::cases(), 'value'))
                ->default(CategoriaServicio::Unas->value);
            $table->boolean('permite_combo_mixto')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disponibilidades', function (Blueprint $table) {
            $table->dropColumn(['categoria', 'permite_combo_mixto']);
        });

        Schema::table('disponibilidades', function (Blueprint $table) {
            $table->renameColumn('profesional_id', 'administradora_id');
        });
    }
};
