<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            // What the agent is doing, for the progress page: thought summaries and tool actions.
            $table->json('activity')->nullable()->after('progress');
        });
    }

    public function down(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->dropColumn('activity');
        });
    }
};
