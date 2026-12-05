<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Review chat tools and moderation. Each reply remembers whether it may
     * search the web, what it did (searches, code runs) and a warning or the
     * closing it gave. The attempt counts warnings and keeps the chat closed
     * for good once the AI closes it.
     */
    public function up(): void
    {
        Schema::table('review_messages', function (Blueprint $table) {
            $table->boolean('web_search')->default(true)->after('suggestions');
            $table->json('activity')->nullable()->after('web_search');
            $table->json('notice')->nullable()->after('activity');
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('review_warnings')->default(0);
            $table->timestamp('review_closed_at')->nullable();
            $table->text('review_closed_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('review_messages', function (Blueprint $table) {
            $table->dropColumn(['web_search', 'activity', 'notice']);
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn(['review_warnings', 'review_closed_at', 'review_closed_reason']);
        });
    }
};
