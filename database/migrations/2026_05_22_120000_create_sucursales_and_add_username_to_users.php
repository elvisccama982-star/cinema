<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sucursales')) {
            Schema::create('sucursales', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code')->unique();
                $table->string('address')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('users', 'username') || ! Schema::hasColumn('users', 'sucursal_id')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'username')) {
                    $table->string('username')->nullable()->unique()->after('name');
                }

                if (! Schema::hasColumn('users', 'sucursal_id')) {
                    $table->foreignId('sucursal_id')->nullable()->after('username')->constrained('sucursales')->nullOnDelete();
                }
            });
        }

        $defaultSucursalId = DB::table('sucursales')->where('code', 'principal')->value('id');

        if (! $defaultSucursalId) {
            $defaultSucursalId = DB::table('sucursales')->insertGetId([
                'name' => 'Sucursal Principal',
                'code' => 'principal',
                'address' => null,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $takenUsernames = DB::table('users')
            ->whereNotNull('username')
            ->pluck('username')
            ->map(fn ($username) => Str::lower((string) $username))
            ->all();

        $users = DB::table('users')->select('id', 'name', 'email', 'username', 'sucursal_id')->orderBy('id')->get();

        foreach ($users as $user) {
            $updates = [];

            if (! filled($user->username)) {
                $baseUsername = $this->baseUsernameFrom($user->email, $user->name, $user->id);
                $candidate = $baseUsername;
                $suffix = 1;

                while (in_array(Str::lower($candidate), $takenUsernames, true)) {
                    $candidate = $baseUsername . $suffix;
                    $suffix++;
                }

                $updates['username'] = $candidate;
                $takenUsernames[] = Str::lower($candidate);
            }

            if (! $user->sucursal_id) {
                $updates['sucursal_id'] = $defaultSucursalId;
            }

            if ($updates !== []) {
                DB::table('users')->where('id', $user->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'sucursal_id') || Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'sucursal_id')) {
                    $table->dropConstrainedForeignId('sucursal_id');
                }

                if (Schema::hasColumn('users', 'username')) {
                    $table->dropUnique(['username']);
                    $table->dropColumn('username');
                }
            });
        }

        Schema::dropIfExists('sucursales');
    }

    private function baseUsernameFrom(?string $email, ?string $name, int $id): string
    {
        $base = $email ? Str::before((string) $email, '@') : '';

        if ($base === '') {
            $base = Str::slug((string) $name, '');
        }

        $base = preg_replace('/[^A-Za-z0-9._-]/', '', (string) $base) ?: ('user' . $id);

        return Str::lower(Str::limit($base, 24, ''));
    }
};
