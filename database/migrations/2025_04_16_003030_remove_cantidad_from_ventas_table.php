<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends \Illuminate\Database\Migrations\Migration {
    public function up()
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('cantidad');
        });
    }

    public function down()
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->integer('cantidad')->default(1); // o lo que era antes
        });
    }
};
