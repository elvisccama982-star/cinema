<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->foreignId('cliente_id')
                  ->nullable()
                  ->after('sala_id')
                  ->constrained('clientes')
                  ->nullOnDelete(); // si borras cliente, deja null
        });
    }
    public function down(): void {
        Schema::table('alquileres', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cliente_id');
        });
    }
};

