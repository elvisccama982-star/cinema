<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            if (! Schema::hasColumn('alquileres', 'is_loyalty_reward')) {
                $table->boolean('is_loyalty_reward')->default(false)->after('is_cumple');
            }
        });
    }

    public function down(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            if (Schema::hasColumn('alquileres', 'is_loyalty_reward')) {
                $table->dropColumn('is_loyalty_reward');
            }
        });
    }
};
