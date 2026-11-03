<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('ventas', function (Blueprint $table) {
        $table->decimal('monto_cobrado', 10, 2)->nullable(); // Campo para el monto cobrado
        $table->string('estado')->default('pendiente'); // Campo para el estado de la venta
    });
}

public function down()
{
    Schema::table('ventas', function (Blueprint $table) {
        $table->dropColumn('monto_cobrado');
        $table->dropColumn('estado');
    });
}

};
