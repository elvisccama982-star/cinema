<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cada Yape queda unido al servicio o venta que pagó, y no se puede usar dos veces. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yapes_recibidos', function (Blueprint $table) {
            $table->foreignId('alquiler_id')->nullable()->after('equipo')->constrained('alquileres')->nullOnDelete();
            $table->foreignId('venta_id')->nullable()->after('alquiler_id')->constrained('ventas')->nullOnDelete();
            $table->dateTime('enlazado_en')->nullable()->after('venta_id');
            $table->foreignId('enlazado_por')->nullable()->after('enlazado_en')->constrained('users')->nullOnDelete();
            $table->index('enlazado_en');
        });
    }

    public function down(): void
    {
        Schema::table('yapes_recibidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('enlazado_por');
            $table->dropIndex(['enlazado_en']);
            $table->dropColumn('enlazado_en');
            $table->dropConstrainedForeignId('venta_id');
            $table->dropConstrainedForeignId('alquiler_id');
        });
    }
};
