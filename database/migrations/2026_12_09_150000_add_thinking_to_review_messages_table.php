<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The model's thought summaries for an assistant reply, shown on the
     * page as its thinking trace.
     */
    public function up(): void
    {
        Schema::table('review_messages', function (Blueprint $table) {
            $table->longText('thinking')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('review_messages', function (Blueprint $table) {
            $table->dropColumn('thinking');
        });
    }
};
