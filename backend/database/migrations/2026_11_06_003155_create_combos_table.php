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
        Schema::create('combos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            // Precio = suma de los servicios incluidos menos 20% (RF-C02); se
            // guarda calculado, no derivado en cada consulta, para que un
            // cambio posterior de precio de un servicio no altere combos ya
            // creados (mismo principio que `turnos.precio_servicio`).
            $table->decimal('precio', 10, 2);
            $table->unsignedInteger('duracion_minutos')->default(120);
            $table->boolean('activo')->default(true);
            $table->foreignId('creado_por')
                ->constrained('usuarios')
                ->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('combos');
    }
};
