<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chat individual entre una clienta y una profesional. Una conversación
     * es el par (clienta_id, profesional_id); `autor_id` es quien escribió
     * cada mensaje (la clienta o la profesional) y `leido_en` marca cuándo lo
     * vio la otra persona (null = sin leer). Se restringe el borrado para no
     * perder el historial si se da de baja a alguna de las dos.
     */
    public function up(): void
    {
        Schema::create('mensajes_directos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clienta_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('profesional_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('autor_id')->constrained('usuarios')->restrictOnDelete();
            $table->text('texto');
            $table->timestamp('leido_en')->nullable();
            $table->timestamps();

            $table->index(['clienta_id', 'profesional_id', 'id']);
            $table->index(['profesional_id', 'clienta_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes_directos');
    }
};
