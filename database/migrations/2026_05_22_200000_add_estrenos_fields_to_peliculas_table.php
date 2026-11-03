<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peliculas', function (Blueprint $table) {
            if (! Schema::hasColumn('peliculas', 'mostrar_en_estrenos')) {
                $table->boolean('mostrar_en_estrenos')->default(false)->after('estado');
            }

            if (! Schema::hasColumn('peliculas', 'imagen_estreno')) {
                $table->string('imagen_estreno')->nullable()->after('mostrar_en_estrenos');
            }

            if (! Schema::hasColumn('peliculas', 'orden_estreno')) {
                $table->unsignedInteger('orden_estreno')->nullable()->after('imagen_estreno');
            }
        });
    }

    public function down(): void
    {
        Schema::table('peliculas', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('peliculas', 'orden_estreno')) {
                $columns[] = 'orden_estreno';
            }

            if (Schema::hasColumn('peliculas', 'imagen_estreno')) {
                $columns[] = 'imagen_estreno';
            }

            if (Schema::hasColumn('peliculas', 'mostrar_en_estrenos')) {
                $columns[] = 'mostrar_en_estrenos';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
