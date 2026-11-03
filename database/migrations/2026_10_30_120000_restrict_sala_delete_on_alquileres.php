<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Antes, eliminar una sala borraba en cascada todos sus servicios (y su historial de cobros).
     * Ahora la base de datos impide eliminar una sala que tenga servicios registrados.
     */
    public function up(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropForeign(['sala_id']);
            $table->foreign('sala_id')->references('id')->on('salas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropForeign(['sala_id']);
            $table->foreign('sala_id')->references('id')->on('salas')->cascadeOnDelete();
        });
    }
};
