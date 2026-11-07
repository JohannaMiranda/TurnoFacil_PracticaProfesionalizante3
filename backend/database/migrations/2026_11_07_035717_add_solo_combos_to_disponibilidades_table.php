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
        // Lunes y miércoles son días "solo combos": no se reservan servicios
        // sueltos esos días (sí se reservan combos). El resto de los días
        // queda en `false` por defecto (comportamiento sin cambios).
        Schema::table('disponibilidades', function (Blueprint $table) {
            $table->boolean('solo_combos')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disponibilidades', function (Blueprint $table) {
            $table->dropColumn('solo_combos');
        });
    }
};
