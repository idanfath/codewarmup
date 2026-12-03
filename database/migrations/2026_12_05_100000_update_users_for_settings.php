<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('default_language')->default('python')->after('theme');
            $table->timestamp('password_changed_at')->nullable()->after('password');
            $table->dropColumn('date_of_birth');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable();
            $table->dropColumn(['default_language', 'password_changed_at']);
        });
    }
};
