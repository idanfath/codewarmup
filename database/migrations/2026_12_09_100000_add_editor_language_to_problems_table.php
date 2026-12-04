<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            // The language the material or request clearly uses; attempts open in it. Null: the user's default.
            $table->string('editor_language', 32)->nullable()->after('time_limit_ms');
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn('editor_language');
        });
    }
};
