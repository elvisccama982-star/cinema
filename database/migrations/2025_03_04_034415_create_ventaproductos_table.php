<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('ventaproductos', function (Blueprint $table) {
            $table->id();
            $table->decimal('total', 10, 2);
            $table->json('productos'); // Guardará los productos vendidos en formato JSON
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('ventaproductos');
    }
};
