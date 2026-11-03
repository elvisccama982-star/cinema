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
        Schema::table('salas', function (Blueprint $table) {
            $table->string('tipo')->default('Normal'); // Agrega el campo tipo
        });
    }
    
    public function down()
    {
        Schema::table('salas', function (Blueprint $table) {
            $table->dropColumn('tipo'); // Para revertir el cambio
        });
    }
    
};
