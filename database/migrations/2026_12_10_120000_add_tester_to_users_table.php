<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tester (demo) mode, set by an admin: no daily generate quota and no review chat limit. tester_until null means until switched off.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_tester')->default(false)->after('is_banned');
            $table->timestamp('tester_until')->nullable()->after('is_tester');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_tester', 'tester_until']);
        });
    }
};
