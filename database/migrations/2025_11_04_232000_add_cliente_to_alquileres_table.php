<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddClienteToAlquileresTable extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('alquileres', 'cliente')) {
            Schema::table('alquileres', function (Blueprint $table) {
                $table->string('cliente')->nullable()->after('sala_id');
            });
        }
    }

    public function down()
    {
        Schema::table('alquileres', function (Blueprint $table) {
            if (Schema::hasColumn('alquileres', 'cliente')) {
                $table->dropColumn('cliente');
            }
        });
    }
}
