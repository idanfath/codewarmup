<?php

namespace App\Ai\Tools;

use App\Enums\GenerationStep;
use App\Services\Generation\GenerationRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Asks the user one or two questions (SRS F-03), at any point of the work
 * and up to a few rounds per generation. The run stops after this step; the
 * answers start a follow-up run from the saved conversation.
 */
class AskUser implements Tool
{
    public function __construct(private readonly GenerationRun $run) {}

    public function name(): string
    {
        return 'ask_user';
    }

    public function description(): Stringable|string
    {
        return 'Ask the user 1–2 short questions, in Indonesian, when you are stuck on something only they can decide: '
            .'the request is unclear, it needs a choice between quite different problems, or validation showed it cannot work as asked. '
            .'Usable at any point of the work, at most '.config('ai.generation.max_question_rounds').' times per generation; '
            .'do not ask when you can make a sensible choice yourself. Offer 2–4 answer options, each a short label with a one-line description, '
            .'and end with a "Terserah AI" option when a default is reasonable. The user can always type their own answer instead. '
            .'This ends your turn; you continue with the answers.';
    }

    public function handle(Request $request): Stringable|string
    {
        $questions = collect((array) ($request['questions'] ?? []))
            ->filter(fn ($question): bool => is_array($question) && filled($question['question'] ?? null))
            ->take(2)
            ->map(fn (array $question): array => [
                'question' => trim((string) $question['question']),
                'options' => collect((array) ($question['options'] ?? []))
                    ->filter(fn ($option): bool => is_array($option) && filled($option['label'] ?? null))
                    ->take(4)
                    ->map(fn (array $option): array => [
                        'label' => trim((string) $option['label']),
                        'description' => filled($option['description'] ?? null) ? trim((string) $option['description']) : null,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        if ($questions === []) {
            return 'No question given. Ask at least one question, or continue without asking.';
        }

        $job = $this->run->job;

        if ($job->questionRoundsLeft() === 0) {
            return 'You already asked as often as allowed. Make a sensible choice yourself and continue.';
        }

        $rounds = $job->question_rounds ?? [];
        $rounds[] = ['questions' => $questions, 'answers' => null];
        $job->update(['questions' => $questions, 'answers' => null, 'question_rounds' => $rounds]);
        $this->run->note('ask', $questions[0]['question'], extra: ['round' => array_key_last($rounds)]);
        $this->run->progress(GenerationStep::Asking);

        return 'Questions sent to the user. Stop here; you will continue with the answers.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'questions' => $schema->array()->min(1)->max(2)->items($schema->object([
                'question' => $schema->string()->required(),
                'options' => $schema->array()->max(4)->items($schema->object([
                    'label' => $schema->string()->required(),
                    'description' => $schema->string()->description('One short line.'),
                ]))->description('Suggested answers.'),
            ]))->required(),
        ];
    }
}
