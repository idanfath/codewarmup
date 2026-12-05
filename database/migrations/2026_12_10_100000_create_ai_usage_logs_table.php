<?php

use App\Enums\AiFeature;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per paid AI call: numbers only, never prompts or replies. Kept when the user is deleted (user_id set null) so totals stay right.
        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('feature', AiFeature::values());
            $table->string('model');
            // The generation job or attempt the call was for.
            $table->nullableMorphs('subject');
            $table->unsignedInteger('input_tokens')->default(0);
            // Subset of input_tokens read from Gemini's cache (billed cheaper).
            $table->unsignedInteger('cached_tokens')->default(0);
            // Output tokens including thinking; thinking_tokens is the subset spent on thinking.
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('thinking_tokens')->default(0);
            $table->unsignedInteger('web_searches')->default(0);
            $table->decimal('audio_seconds', 8, 2)->default(0);
            $table->unsignedInteger('pages')->default(0);
            $table->decimal('cost_usd', 12, 6)->default(0);
            $table->boolean('tester')->default(false);
            $table->timestamp('created_at')->index();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
    }
};
