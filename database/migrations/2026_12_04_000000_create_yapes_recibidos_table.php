<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pagos de Yape que la app leyó de las notificaciones del celular de caja. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yapes_recibidos', function (Blueprint $table) {
            $table->id();
            $table->decimal('monto', 10, 2);
            $table->string('remitente', 120);
            $table->string('codigo_seguridad', 10)->nullable();
            $table->string('texto', 500);
            $table->dateTime('recibido_en');
            // Evita guardar dos veces la misma notificación si la app la reenvía
            $table->string('huella', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('equipo', 80)->nullable();
            $table->dateTime('revisado_en')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('recibido_en');
            $table->index('revisado_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yapes_recibidos');
    }
};
