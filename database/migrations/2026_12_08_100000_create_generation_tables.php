<?php

use App\Enums\GenerationStatus;
use App\Enums\MaterialParseStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per distinct file (SRS F-02, NF-07): the same bytes uploaded
        // again, by anyone, reuse the stored file and its parse.
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->char('file_hash', 64)->unique();
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->string('storage_path');
            $table->enum('parse_status', MaterialParseStatus::values())->default(MaterialParseStatus::defaultValue());
            $table->json('pages')->nullable();
            $table->string('parse_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('generation_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('problem_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', GenerationStatus::values())->default(GenerationStatus::defaultValue());
            $table->text('description');
            // ask_user: the questions shown, then the user's answers.
            $table->json('questions')->nullable();
            $table->json('answers')->nullable();
            $table->timestamp('answer_deadline')->nullable();
            // The AI SDK conversation that holds the agent's history for a resume.
            $table->string('conversation_id', 36)->nullable();
            $table->json('progress')->nullable();
            $table->unsignedTinyInteger('submissions')->default(0);
            // Kept for debugging a failed generation (SRS 6.4).
            $table->json('last_draft')->nullable();
            $table->json('validation_log')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->json('warnings')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            // Equals user_id only while active, so the unique index allows one
            // active generation per user (F-17), as attempts do.
            $table->unsignedBigInteger('active_user_id')->nullable()->storedAs(sprintf(
                "case when status in ('%s') then user_id end",
                implode("','", array_map(fn (GenerationStatus $status) => $status->value, GenerationStatus::active())),
            ));
            $table->unique('active_user_id');
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('generation_job_material', function (Blueprint $table) {
            $table->foreignId('generation_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->string('file_name');
            $table->unsignedTinyInteger('position');

            $table->primary(['generation_job_id', 'material_id']);
        });

        Schema::create('material_problem', function (Blueprint $table) {
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->string('file_name');
            $table->unsignedTinyInteger('position');

            $table->primary(['material_id', 'problem_id']);
        });

        Schema::table('problems', function (Blueprint $table) {
            // Embedding of title, topics and statement for the duplicate check (6.4 step 9).
            $table->json('embedding')->nullable()->after('time_limit_ms');
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn('embedding');
        });

        Schema::dropIfExists('material_problem');
        Schema::dropIfExists('generation_job_material');
        Schema::dropIfExists('generation_jobs');
        Schema::dropIfExists('materials');
    }
};
