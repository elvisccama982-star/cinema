<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->foreignId('promotion_code_id')->nullable()->after('cliente_id')->constrained('promotion_codes')->nullOnDelete();
            $table->decimal('precio_original', 10, 2)->nullable()->after('precio');
            $table->decimal('descuento_monto', 10, 2)->nullable()->after('precio_original');
            $table->string('descuento_codigo')->nullable()->after('descuento_monto');
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('promotion_code_id')->nullable()->after('alquiler_id')->constrained('promotion_codes')->nullOnDelete();
            $table->decimal('total_original', 10, 2)->nullable()->after('total');
            $table->decimal('descuento_monto', 10, 2)->nullable()->after('total_original');
            $table->string('descuento_codigo')->nullable()->after('descuento_monto');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_code_id');
            $table->dropColumn(['total_original', 'descuento_monto', 'descuento_codigo']);
        });

        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_code_id');
            $table->dropColumn(['precio_original', 'descuento_monto', 'descuento_codigo']);
        });
    }
};
