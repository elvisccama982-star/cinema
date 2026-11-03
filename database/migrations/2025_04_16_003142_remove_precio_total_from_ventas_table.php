<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends \Illuminate\Database\Migrations\Migration {
    public function up()
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('precio_total');
        });
    }

    public function down()
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('precio_total', 8, 2)->default(0);
        });
    }
};

