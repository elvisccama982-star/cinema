<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('failed_login_attempts')->default(0)->after('last_login_at');
            $table->timestamp('locked_at')->nullable()->after('failed_login_attempts');
            $table->boolean('force_password_change')->default(false)->after('locked_at');
            $table->timestamp('password_changed_at')->nullable()->after('force_password_change');
            $table->timestamp('temporary_password_assigned_at')->nullable()->after('password_changed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'failed_login_attempts',
                'locked_at',
                'force_password_change',
                'password_changed_at',
                'temporary_password_assigned_at',
            ]);
        });
    }
};
