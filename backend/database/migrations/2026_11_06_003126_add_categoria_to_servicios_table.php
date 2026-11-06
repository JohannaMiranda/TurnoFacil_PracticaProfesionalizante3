<?php

use App\Enums\CategoriaServicio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            // Default "uñas": es la categoría con la que arrancó el negocio y
            // la que ya tienen los servicios sembrados hasta ahora.
            $table->enum('categoria', array_column(CategoriaServicio::cases(), 'value'))
                ->default(CategoriaServicio::Unas->value);
            $table->boolean('es_adicional')->default(false);
            // La duración deja de ser un número fijo: el catálogo real da un
            // rango (p. ej. "45 a 60 minutos"). La agenda bloquea el máximo del
            // rango (RF-S05). Quedan nullable y se completan abajo a partir de
            // `duracion_minutos`, en vez de un `change()` a NOT NULL: el
            // proyecto no tiene instalado doctrine/dbal (necesario para eso) y
            // agregarlo es un cambio de dependencias que no corresponde a esta
            // tarea (ver docs/decisiones.md).
            $table->unsignedInteger('duracion_min')->nullable();
            $table->unsignedInteger('duracion_max')->nullable();
        });

        DB::table('servicios')->update([
            'duracion_min' => DB::raw('duracion_minutos'),
            'duracion_max' => DB::raw('duracion_minutos'),
        ]);

        Schema::table('servicios', function (Blueprint $table) {
            $table->dropColumn('duracion_minutos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->unsignedInteger('duracion_minutos')->nullable();
        });

        DB::table('servicios')->update([
            'duracion_minutos' => DB::raw('duracion_max'),
        ]);

        Schema::table('servicios', function (Blueprint $table) {
            $table->dropColumn(['categoria', 'es_adicional', 'duracion_min', 'duracion_max']);
        });
    }
};
