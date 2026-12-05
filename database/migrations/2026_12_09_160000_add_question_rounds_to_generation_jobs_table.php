<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every round of questions the agent asked, with the user's answers, so
     * it can ask more than once. `questions`/`answers` keep the latest round.
     * Jobs that already asked get their one round, and their "ask" feed line
     * points at it.
     */
    public function up(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->json('question_rounds')->nullable()->after('answers');
        });

        DB::table('generation_jobs')->whereNotNull('questions')->orderBy('id')->each(function (object $job): void {
            $activity = json_decode((string) $job->activity, true) ?: [];

            foreach ($activity as $index => $entry) {
                if (($entry['kind'] ?? null) === 'ask') {
                    $activity[$index]['round'] = 0;

                    break;
                }
            }

            DB::table('generation_jobs')->where('id', $job->id)->update([
                'question_rounds' => json_encode([[
                    'questions' => json_decode((string) $job->questions, true),
                    'answers' => $job->answers === null ? null : json_decode((string) $job->answers, true),
                ]]),
                'activity' => json_encode($activity),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('generation_jobs', function (Blueprint $table) {
            $table->dropColumn('question_rounds');
        });
    }
};
