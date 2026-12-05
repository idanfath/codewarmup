<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether the agent may search the web for this job (a toggle on the
     * generate card, on by default). A retry keeps the job's choice.
     */
    public function up(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->boolean('web_search')->default(true)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->dropColumn('web_search');
        });
    }
};
