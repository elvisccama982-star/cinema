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
        if (! Schema::hasColumn('ventas', 'estado')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->string('estado')->default('pendiente')->after('vuelto');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('ventas', 'estado')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->dropColumn('estado');
            });
        }
    }
};
