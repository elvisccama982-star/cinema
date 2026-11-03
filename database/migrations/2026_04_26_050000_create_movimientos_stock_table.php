<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('producto_nombre');
            $table->string('tipo', 40);
            $table->string('origen', 40)->default('sistema');
            $table->integer('cantidad');
            $table->integer('stock_anterior');
            $table->integer('stock_nuevo');
            $table->string('motivo')->nullable();
            $table->text('detalle')->nullable();
            $table->string('referencia_tipo', 80)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->timestamps();

            $table->index(['producto_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('tipo');
        });

        $now = now();

        $productos = DB::table('productos')
            ->select('id', 'nombre', 'stock', 'created_at', 'updated_at')
            ->get();

        foreach ($productos as $producto) {
            DB::table('movimientos_stock')->insert([
                'producto_id' => $producto->id,
                'user_id' => null,
                'producto_nombre' => $producto->nombre,
                'tipo' => 'saldo_inicial',
                'origen' => 'migracion',
                'cantidad' => (int) $producto->stock,
                'stock_anterior' => 0,
                'stock_nuevo' => (int) $producto->stock,
                'motivo' => 'Saldo inicial al habilitar el kardex.',
                'detalle' => 'Historial previo no disponible. Se registro el stock actual como punto de partida.',
                'referencia_tipo' => null,
                'referencia_id' => null,
                'created_at' => $producto->created_at ?? $now,
                'updated_at' => $producto->updated_at ?? $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
    }
};
