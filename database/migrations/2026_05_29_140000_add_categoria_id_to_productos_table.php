<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            if (! Schema::hasColumn('productos', 'categoria_id')) {
                $table->foreignId('categoria_id')
                    ->nullable()
                    ->after('imagen')
                    ->constrained('categoria_productos')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            if (Schema::hasColumn('productos', 'categoria_id')) {
                $table->dropConstrainedForeignId('categoria_id');
            }
        });
    }
};
