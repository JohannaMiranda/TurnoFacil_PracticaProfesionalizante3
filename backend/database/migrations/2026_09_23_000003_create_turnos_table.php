<?php

use App\Enums\EstadoTurno;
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
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clienta_id')
                ->constrained('usuarios')
                ->restrictOnDelete();
            $table->foreignId('servicio_id')
                ->constrained('servicios')
                ->restrictOnDelete();
            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->decimal('precio_servicio', 10, 2);
            $table->enum('estado', array_column(EstadoTurno::cases(), 'value'))
                ->default(EstadoTurno::Pendiente->value);
            $table->string('motivo_cancelacion')->nullable();
            $table->timestamps();

            // Soporte de consulta para el control de superposicion (RF-09/RF-10);
            // la exclusividad real de horario se valida en una transaccion en la
            // capa de servicios, no aqui (docs/03_modelo_de_datos.md, seccion 5).
            $table->index(['fecha', 'hora_inicio']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('turnos');
    }
};
