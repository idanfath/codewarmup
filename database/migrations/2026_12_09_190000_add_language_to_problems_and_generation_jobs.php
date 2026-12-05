<?php

use App\Enums\ProgrammingLanguage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A problem belongs to one language: its solutions are written and timed
     * in it, and the student solves it only in it. The user picks it when
     * generating. Problems made before were language-free with Python
     * solutions, so they become Python; the old editor hint goes away.
     */
    public function up(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->enum('language', ProgrammingLanguage::values())->default(ProgrammingLanguage::defaultValue())->after('description');
        });

        Schema::table('problems', function (Blueprint $table) {
            $table->enum('language', ProgrammingLanguage::values())->default(ProgrammingLanguage::defaultValue())->after('difficulty');
            $table->text('starter_code')->nullable()->after('brute_force_solution');
        });

        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn('editor_language');
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->string('editor_language', 32)->nullable();
            $table->dropColumn(['language', 'starter_code']);
        });

        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->dropColumn('language');
        });
    }
};
