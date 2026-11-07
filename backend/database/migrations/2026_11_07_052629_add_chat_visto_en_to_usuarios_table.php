<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Cuándo vio por última vez el chat interno esta usuaria (administradora
     * o profesional; nunca una clienta): marca hasta dónde ya leyó, para el
     * indicador de mensajes no leídos (RF-CH02). Nullable: nunca visitó el chat.
     */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->timestamp('chat_visto_en')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('chat_visto_en');
        });
    }
};
