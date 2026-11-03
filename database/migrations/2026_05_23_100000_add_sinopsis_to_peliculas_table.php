<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peliculas', function (Blueprint $table) {
            if (! Schema::hasColumn('peliculas', 'sinopsis')) {
                $table->text('sinopsis')->nullable()->after('orden_estreno');
            }
        });
    }

    public function down(): void
    {
        Schema::table('peliculas', function (Blueprint $table) {
            if (Schema::hasColumn('peliculas', 'sinopsis')) {
                $table->dropColumn('sinopsis');
            }
        });
    }
};
