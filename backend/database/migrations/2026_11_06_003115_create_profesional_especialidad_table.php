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
        // Qué categorías atiende cada profesional (manicurista, lashista, o
        // ambas — caso de Doris Miranda). `usuario_id` referencia una fila de
        // `usuarios` con rol Profesional.
        Schema::create('profesional_especialidad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')
                ->constrained('usuarios')
                ->cascadeOnDelete();
            $table->enum('categoria', array_column(CategoriaServicio::cases(), 'value'));
            $table->timestamps();

            $table->unique(['usuario_id', 'categoria']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profesional_especialidad');
    }
};
