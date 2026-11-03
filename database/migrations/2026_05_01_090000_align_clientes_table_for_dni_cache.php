<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (! Schema::hasColumn('clientes', 'dni')) {
                $table->string('dni', 8)->nullable()->after('id');
            }

            if (! Schema::hasColumn('clientes', 'nombre_completo')) {
                $table->string('nombre_completo')->nullable()->after('dni');
            }

            if (! Schema::hasColumn('clientes', 'fecha_nacimiento')) {
                $table->date('fecha_nacimiento')->nullable()->after('nombre_completo');
            }

            if (! Schema::hasColumn('clientes', 'fuente_dni')) {
                $table->string('fuente_dni', 20)->nullable()->after('fecha_nacimiento');
            }
        });

        if (Schema::hasColumn('clientes', 'nombre') && Schema::hasColumn('clientes', 'nombre_completo')) {
            DB::table('clientes')
                ->whereNull('nombre_completo')
                ->whereNotNull('nombre')
                ->update([
                    'nombre_completo' => DB::raw('nombre'),
                ]);
        }

        try {
            Schema::table('clientes', function (Blueprint $table) {
                $table->index('dni', 'clientes_dni_index');
            });
        } catch (\Throwable $exception) {
            // El indice ya existe o la base no lo requiere.
        }
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (Schema::hasColumn('clientes', 'fuente_dni')) {
                $table->dropColumn('fuente_dni');
            }

            if (Schema::hasColumn('clientes', 'fecha_nacimiento')) {
                $table->dropColumn('fecha_nacimiento');
            }

            if (Schema::hasColumn('clientes', 'nombre_completo')) {
                $table->dropColumn('nombre_completo');
            }

            if (Schema::hasColumn('clientes', 'dni')) {
                $table->dropColumn('dni');
            }
        });
    }
};
