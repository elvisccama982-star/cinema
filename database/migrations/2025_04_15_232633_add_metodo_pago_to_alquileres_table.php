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
        Schema::table('alquileres', function (Blueprint $table) {
            $table->string('metodo_pago')->nullable()->after('precio');
        });
    }
    
    public function down()
    {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropColumn('metodo_pago');
        });
    }
};
