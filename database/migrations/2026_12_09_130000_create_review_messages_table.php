<?php

use App\Enums\ReviewMessageRole;
use App\Enums\ReviewMessageStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The AI review chat of a finished attempt (SRS F-13, F-14, F-19): one thread per attempt.
        Schema::create('review_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ReviewMessageRole::values());
            $table->longText('content');
            // Suggested follow-up questions, set on a finished assistant reply.
            $table->json('suggestions')->nullable();
            $table->enum('status', ReviewMessageStatus::values())->default(ReviewMessageStatus::defaultValue());
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_messages');
    }
};
