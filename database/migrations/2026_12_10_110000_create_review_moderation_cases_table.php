<?php

use App\Enums\ModerationCaseType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A copy of the review chat around each warning or closing by the AI, the only chat text admins can read. Pruned after 90 days.
        Schema::create('review_moderation_cases', function (Blueprint $table) {
            $table->id();
            // Kept when the problem or attempt is deleted, so abuse cannot be hidden that way.
            $table->foreignId('attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ModerationCaseType::values());
            $table->text('reason');
            // [{id, role, content, at}]: the message that triggered it and up to 5 before, never ones an earlier case of the attempt already copied.
            $table->json('messages');
            $table->unsignedBigInteger('trigger_message_id');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['reviewed_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_moderation_cases');
    }
};
