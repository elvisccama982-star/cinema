<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->decimal('ingresos_efectivo', 10, 2)->default(0)->after('total_ingresos');
            $table->decimal('ingresos_yape', 10, 2)->default(0)->after('ingresos_efectivo');
            $table->decimal('ingresos_otros', 10, 2)->default(0)->after('ingresos_yape');
            $table->decimal('ingresos_sin_metodo', 10, 2)->default(0)->after('ingresos_otros');
            $table->decimal('saldo_esperado_efectivo', 10, 2)->default(0)->after('diferencia');
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->string('metodo_pago')->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('metodo_pago');
        });

        Schema::table('cajas', function (Blueprint $table) {
            $table->dropColumn([
                'ingresos_efectivo',
                'ingresos_yape',
                'ingresos_otros',
                'ingresos_sin_metodo',
                'saldo_esperado_efectivo',
            ]);
        });
    }
};
