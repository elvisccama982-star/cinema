<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('peliculas', 'imagen')) {
            Schema::table('peliculas', function (Blueprint $table) {
                $table->dropColumn('imagen');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('peliculas', 'imagen')) {
            Schema::table('peliculas', function (Blueprint $table) {
                $table->string('imagen')->nullable();
            });
        }
    }
};
