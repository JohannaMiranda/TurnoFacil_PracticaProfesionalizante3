<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Qué profesional hizo ese servicio puntual de un turno. Hace falta para
     * los combos mixtos (RF-C06 de la ampliación): un combo mixto lo
     * atienden dos profesionales a la vez sobre un único turno, una por
     * categoría — no entra en la única FK `turnos.profesional_id`. Para un
     * adicional de un servicio suelto, o un combo de una sola categoría,
     * todas las filas de un mismo turno llevan la misma profesional que
     * `turnos.profesional_id`; queda nullable porque las filas de
     * adicionales ya sembradas antes de esta columna no la tienen.
     */
    public function up(): void
    {
        Schema::table('turno_servicio', function (Blueprint $table) {
            $table->foreignId('profesional_id')
                ->nullable()
                ->after('servicio_id')
                ->constrained('usuarios')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('turno_servicio', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profesional_id');
        });
    }
};
