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
        Schema::table('turnos', function (Blueprint $table) {
            // Nullable a nivel de esquema: todavía no existe ninguna fila con
            // rol Profesional cuando corre esta migración (se siembran en la
            // tarea siguiente), así que no hay a quién asignarle los turnos
            // que ya existan en una base de desarrollo. RNF-01 pide asignarlos
            // a una profesional por defecto una vez que exista una — ese
            // backfill lo hace el seeder de profesionales, no esta migración.
            // De ahí en más, todo turno nuevo lo exige la validación del
            // controlador (igual que ya pasa hoy con otras reglas que no son
            // constraints de BD, ver docs/03_modelo_de_datos.md sección 4.1).
            $table->foreignId('profesional_id')
                ->nullable()
                ->after('clienta_id')
                ->constrained('usuarios')
                ->restrictOnDelete();

            $table->foreignId('combo_id')
                ->nullable()
                ->after('servicio_id')
                ->constrained('combos')
                ->restrictOnDelete();

            $table->boolean('a_domicilio')->default(false);
            $table->string('direccion')->nullable();
            $table->boolean('servicio_ajeno')->default(false);
            // El catálogo da "hasta $4.000" para uñas (no un monto fijo): se
            // carga a mano al reservar, con ese valor precargado como
            // sugerencia.
            $table->decimal('recargo_servicio_ajeno', 10, 2)->nullable();
            $table->decimal('precio_total', 10, 2)->nullable();
            $table->unsignedInteger('duracion_total')->nullable();
        });

        Schema::table('turnos', function (Blueprint $table) {
            // Reemplaza el índice ['fecha', 'hora_inicio']: ahora que puede
            // haber varias profesionales, hay que acotar también por
            // profesional_id para que la consulta de superposición no cruce
            // turnos de profesionales distintas entre sí. Sigue siendo un
            // índice de soporte de consulta, no un UNIQUE: un turno cancelado
            // no debe impedir reservar el mismo horario de nuevo (ver test
            // test_un_turno_cancelado_no_impide_reservar_el_horario), así que
            // la exclusividad real se sigue validando en la transacción de la
            // capa de servicios, no acá. (El documento original pedía este
            // índice sobre "manicurista_id" — se corrige a "profesional_id"
            // para que coincida con el resto del modelo.)
            $table->dropIndex(['fecha', 'hora_inicio']);
            $table->index(['profesional_id', 'fecha', 'hora_inicio']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropIndex(['profesional_id', 'fecha', 'hora_inicio']);
            $table->index(['fecha', 'hora_inicio']);
        });

        Schema::table('turnos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profesional_id');
            $table->dropConstrainedForeignId('combo_id');
            $table->dropColumn([
                'a_domicilio',
                'direccion',
                'servicio_ajeno',
                'recargo_servicio_ajeno',
                'precio_total',
                'duracion_total',
            ]);
        });
    }
};
