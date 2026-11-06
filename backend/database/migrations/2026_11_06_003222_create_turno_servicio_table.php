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
        // Adicionales de un turno (nail art, piedrería, retirado, a domicilio,
        // etc. — RF-S03, RF-S06). El servicio principal sigue en
        // `turnos.servicio_id`/`precio_servicio`, no se duplica acá: esta
        // tabla es solo para lo que se suma al principal.
        Schema::create('turno_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turno_id')
                ->constrained('turnos')
                ->cascadeOnDelete();
            $table->foreignId('servicio_id')
                ->constrained('servicios')
                ->restrictOnDelete();
            // Precio del adicional al momento de la reserva: igual que
            // `turnos.precio_servicio`, para que un cambio de precio posterior
            // no altere turnos ya reservados.
            $table->decimal('precio', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('turno_servicio');
    }
};
