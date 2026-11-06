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
        // Qué servicios ofrece cada profesional (RF-M05). No todas ofrecen lo
        // mismo: Cynthia y Lelia solo uñas, Doris ambas categorías.
        Schema::create('profesional_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')
                ->constrained('usuarios')
                ->cascadeOnDelete();
            $table->foreignId('servicio_id')
                ->constrained('servicios')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['usuario_id', 'servicio_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profesional_servicio');
    }
};
