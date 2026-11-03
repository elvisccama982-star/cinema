<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('alquileres')
            ->join('clientes', 'alquileres.cliente_id', '=', 'clientes.id')
            ->whereNotNull('alquileres.cliente_id')
            ->whereColumn('alquileres.created_at', '<', 'clientes.created_at')
            ->select('alquileres.id')
            ->orderBy('alquileres.id')
            ->pluck('alquileres.id')
            ->chunk(200)
            ->each(function ($ids): void {
                DB::table('alquileres')
                    ->whereIn('id', $ids->all())
                    ->update(['cliente_id' => null]);
            });
    }

    public function down(): void
    {
        // No es reversible de forma segura porque no se puede reconstruir
        // automaticamente a que cliente apuntaba cada enlace ambiguo.
    }
};
