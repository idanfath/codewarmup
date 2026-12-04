<?php

use App\Enums\AttemptStatus;
use App\Enums\Difficulty;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('current_streak')->default(0)->after('timezone');
            $table->date('last_streak_date')->nullable()->after('current_streak');
        });

        Schema::create('problems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->enum('difficulty', Difficulty::values());
            $table->json('topics');
            $table->text('idea_summary');
            $table->text('statement_md');
            $table->json('hints');
            $table->text('editorial_md');
            $table->text('reference_solution');
            $table->text('brute_force_solution')->nullable();
            $table->unsignedInteger('time_limit_ms');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->longText('input');
            $table->longText('expected_output');
            $table->boolean('is_sample')->default(false);
            $table->boolean('is_small')->default(false);

            $table->unique(['problem_id', 'position']);
        });

        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->enum('status', AttemptStatus::values())->default(AttemptStatus::defaultValue());
            $table->string('language', 32);
            $table->json('drafts')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('score_breakdown')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            // Equals user_id only while running, so the unique index below
            // allows one running attempt per user (NULLs never collide).
            $table->unsignedBigInteger('running_user_id')->nullable()
                ->storedAs("case when status = 'running' then user_id end");

            $table->unique(['problem_id', 'number']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'finished_at']);
            $table->unique('running_user_id');
        });

        Schema::create('snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('language', 32);
            $table->longText('code');
            $table->char('code_hash', 64);
            $table->unsignedSmallInteger('passed_tests');
            $table->unsignedSmallInteger('total_tests');
            $table->json('test_results');
            $table->json('first_failure')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['attempt_id', 'number']);
        });

        Schema::create('hint_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->unsignedSmallInteger('after_submits');
            $table->timestamp('created_at')->nullable();

            $table->unique(['attempt_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hint_events');
        Schema::dropIfExists('snapshots');
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('test_cases');
        Schema::dropIfExists('problems');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['current_streak', 'last_streak_date']);
        });
    }
};
