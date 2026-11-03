<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('alquileres', 'is_cumple')) {
            Schema::table('alquileres', function (Blueprint $table) {
                $table->boolean('is_cumple')->default(false)->after('metodo_pago')->nullable(false);
            });
        }
    }

    public function down()
    {
        Schema::table('alquileres', function (Blueprint $table) {
            if (Schema::hasColumn('alquileres', 'is_cumple')) {
                $table->dropColumn('is_cumple');
            }
        });
    }
};
