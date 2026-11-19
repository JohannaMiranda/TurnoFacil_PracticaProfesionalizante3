<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            // Fecha en que Mercado Pago acreditó el pago; null = sin pagar online.
            $table->timestamp('pagado_en')->nullable();
            $table->string('mp_payment_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['pagado_en', 'mp_payment_id']);
        });
    }
};
