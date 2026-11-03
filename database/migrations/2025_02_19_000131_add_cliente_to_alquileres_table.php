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
        if (! Schema::hasColumn('alquileres', 'cliente')) {
            Schema::table('alquileres', function (Blueprint $table) {
                $table->string('cliente')->after('sala_id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('alquileres', 'cliente')) {
            Schema::table('alquileres', function (Blueprint $table) {
                $table->dropColumn('cliente');
            });
        }
    }

};
