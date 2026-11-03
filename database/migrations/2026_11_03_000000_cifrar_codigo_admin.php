<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('admin_codes')->get()->each(function ($fila) {
            if (! Hash::isHashed((string) $fila->code)) {
                DB::table('admin_codes')->where('id', $fila->id)->update(['code' => Hash::make((string) $fila->code)]);
            }
        });
    }

    /** Un código cifrado no se puede volver a leer: para deshacer hay que restaurar un respaldo. */
    public function down(): void
    {
    }
};
