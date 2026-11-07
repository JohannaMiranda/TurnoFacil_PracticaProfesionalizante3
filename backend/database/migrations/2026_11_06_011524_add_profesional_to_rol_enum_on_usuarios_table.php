<?php

use App\Enums\Rol;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No puede correr dentro de una transacción: en SQLite, `PRAGMA
     * foreign_keys` solo tiene efecto fuera de una transacción activa.
     */
    public $withinTransaction = false;

    /**
     * Agrega 'profesional' al CHECK del enum `usuarios.rol`. `Schema::table`
     * no alcanza para esto: cambiar un enum existente requiere `change()`,
     * que necesita doctrine/dbal (no instalado en el proyecto — agregarlo es
     * un cambio de dependencias que no corresponde a esta tarea). MySQL sí
     * soporta `MODIFY COLUMN` por SQL nativo sin dbal; SQLite no soporta
     * alterar un CHECK existente de ninguna forma, así que hay que
     * reconstruir la tabla (patrón estándar de SQLite para este caso).
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->reconstruirTablaEnSqlite();

            return;
        }

        DB::statement("ALTER TABLE usuarios MODIFY rol ENUM('administradora','clienta','profesional') NOT NULL");
    }

    private function reconstruirTablaEnSqlite(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        Schema::create('usuarios_nuevo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('telefono')->nullable();
            $table->string('password');
            $table->enum('rol', array_column(Rol::cases(), 'value'));
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::statement(<<<'SQL'
            INSERT INTO usuarios_nuevo
                (id, nombre, apellido, email, telefono, password, rol, activo, created_at, updated_at)
            SELECT id, nombre, apellido, email, telefono, password, rol, activo, created_at, updated_at
            FROM usuarios
        SQL);

        Schema::drop('usuarios');
        Schema::rename('usuarios_nuevo', 'usuarios');

        DB::statement('PRAGMA foreign_keys = ON');
    }

    /**
     * No se implementa: revertir requeriría el mismo tipo de reconstrucción
     * y, si ya existe algún usuario con rol Profesional, no hay a qué rol
     * anterior volverlo sin perder información.
     */
    public function down(): void {}
};
