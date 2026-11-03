<?php

use App\Support\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ventas', 'user_id')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('metodo_pago')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('ventas', 'charged_by')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->foreignId('charged_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('alquileres', 'user_id')) {
            Schema::table('alquileres', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('is_cumple')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('cobros', 'user_id')) {
            Schema::table('cobros', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('fecha_cobro')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('last_login_at')->nullable()->after('activo');
            });
        }

        $this->syncRoleCatalog();

        if (Schema::hasColumn('ventas', 'user_id') && Schema::hasColumn('ventas', 'charged_by')) {
            DB::table('ventas')
                ->whereNotNull('user_id')
                ->whereNull('charged_by')
                ->where('estado', 'pagado')
                ->update([
                    'charged_by' => DB::raw('user_id'),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ventas', 'charged_by')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->dropConstrainedForeignId('charged_by');
            });
        }

        if (Schema::hasColumn('ventas', 'user_id')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('alquileres', 'user_id')) {
            Schema::table('alquileres', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('cobros', 'user_id')) {
            Schema::table('cobros', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('last_login_at');
            });
        }
    }

    private function syncRoleCatalog(): void
    {
        foreach (RoleCatalog::currentPermissions() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (RoleCatalog::defaultRolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $currentPermissions = $role->permissions->pluck('name')->all();
            $missingPermissions = array_values(array_diff($permissions, $currentPermissions));

            if ($missingPermissions !== []) {
                $role->givePermissionTo($missingPermissions);
            }
        }
    }
};
