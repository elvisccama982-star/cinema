<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Antes, eliminar una película borraba en cascada todos sus servicios (y su historial de cobros).
     * Ahora la base de datos impide eliminar una película que tenga servicios registrados.
     */
    public function up(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropForeign(['pelicula_id']);
            $table->foreign('pelicula_id')->references('id')->on('peliculas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropForeign(['pelicula_id']);
            $table->foreign('pelicula_id')->references('id')->on('peliculas')->cascadeOnDelete();
        });
    }
};
