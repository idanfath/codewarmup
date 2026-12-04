<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            // Summary of the older review chat messages (SRS 6.6), and the last message it covers.
            $table->text('review_summary')->nullable();
            $table->unsignedBigInteger('review_summary_through')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn(['review_summary', 'review_summary_through']);
        });
    }
};
