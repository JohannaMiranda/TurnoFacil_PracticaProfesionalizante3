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
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            // Sin restricción única a nivel de tabla: la regla real (RF-04) es "único
            // entre servicios activos", que permite reutilizar el nombre de un servicio
            // dado de baja y se valida en la capa de aplicación (ServicioController).
            $table->string('nombre');
            $table->unsignedInteger('duracion_minutos');
            $table->decimal('precio', 10, 2);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};
