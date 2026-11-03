<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cobros', 'vuelto')) {
            Schema::table('cobros', function (Blueprint $table) {
                $table->decimal('vuelto', 10, 2)->nullable()->after('monto');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cobros', 'vuelto')) {
            Schema::table('cobros', function (Blueprint $table) {
                $table->dropColumn('vuelto');
            });
        }
    }
};
