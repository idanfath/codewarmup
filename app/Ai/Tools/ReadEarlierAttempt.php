<?php

namespace App\Ai\Tools;

use App\Enums\AttemptStatus;
use App\Models\Attempt;
use App\Services\Review\ReviewContext;
use App\Services\Review\ReviewTurn;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Lets the review tutor read the student's own earlier attempts at the same
 * problem, only through this call: never later attempts, a running one, or
 * anyone else's (the query is scoped to the attempt under review).
 */
class ReadEarlierAttempt implements Tool
{
    public function __construct(private readonly ReviewTurn $turn) {}

    public function name(): string
    {
        return 'read_earlier_attempt';
    }

    public function description(): Stringable|string
    {
        return 'Read the student\'s own earlier finished attempts at this same problem, for example to compare progress or to see an approach they tried before. '
            .'Without number: lists the earlier attempts (number, result, score, submits, date). '
            .'With number: that attempt\'s outcome, submits with their code and test results, and hints opened. '
            .'Only use it when the student asks about an earlier attempt or when comparing clearly helps.';
    }

    public function handle(Request $request): Stringable|string
    {
        $number = $request->integer('number');
        $earlier = $this->earlier();

        if ($number <= 0) {
            $attempts = $earlier->withCount('snapshots')->orderBy('number')->get();

            if ($attempts->isEmpty()) {
                return 'This is the student\'s first finished attempt at this problem; there are no earlier ones.';
            }

            $this->turn->note('read', 'Melihat daftar attempt sebelumnya');

            return "Earlier finished attempts at this problem:\n".$attempts
                ->map(fn (Attempt $attempt): string => sprintf(
                    '- Attempt %d: %s, score %d/100, %d submit(s), finished %s',
                    $attempt->number,
                    $attempt->status === AttemptStatus::Passed ? 'passed' : 'gave up',
                    $attempt->score,
                    $attempt->snapshots_count,
                    $attempt->finished_at?->toDateString() ?? '?',
                ))
                ->implode("\n");
        }

        $attempt = $earlier->where('number', $number)->first();

        if ($attempt === null) {
            return "There is no earlier finished attempt {$number}. Call without number to list them.";
        }

        $this->turn->note('read', "Membaca attempt {$number}");

        return (new ReviewContext($attempt))->attemptRecord();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->integer()->description('The earlier attempt to read. Leave out to list them.'),
        ];
    }

    /**
     * @return Builder<Attempt>
     */
    private function earlier(): Builder
    {
        $current = $this->turn->attempt;

        return Attempt::query()
            ->where('problem_id', $current->problem_id)
            ->where('user_id', $current->user_id)
            ->where('number', '<', $current->number)
            ->where('status', '!=', AttemptStatus::Running);
    }
}
