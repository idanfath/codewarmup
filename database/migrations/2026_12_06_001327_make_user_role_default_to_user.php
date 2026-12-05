<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sign-ups never set a role, so new accounts had none and saw an empty
 * sidebar. Every account is now a user unless made an admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNull('role')->update(['role' => UserRole::defaultValue()]);

        // Laravel cannot change an enum column on PostgreSQL (it is a check constraint there).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("alter table users alter column role set default '".UserRole::defaultValue()."', alter column role set not null");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', UserRole::values())->default(UserRole::defaultValue())->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table users alter column role drop default, alter column role drop not null');

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', UserRole::values())->nullable()->change();
        });
    }
};
