<?php

namespace App\Ai\Tools;

use App\Enums\GenerationStep;
use App\Services\Generation\GenerationRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Asks the user one or two questions (SRS F-03). The run stops after this
 * step; the answers start a follow-up run from the saved conversation.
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
        return 'Ask the user 1–2 short questions, in Indonesian, when the description leaves something essential open. '
            .'Only once per generation, and not when the description is enough. Offer answer options when you can. '
            .'This ends your turn; you continue with the answers.';
    }

    public function handle(Request $request): Stringable|string
    {
        $questions = collect((array) ($request['questions'] ?? []))
            ->filter(fn ($question): bool => is_array($question) && filled($question['question'] ?? null))
            ->take(2)
            ->map(fn (array $question): array => [
                'question' => trim((string) $question['question']),
                'options' => array_values(array_slice(array_filter(array_map(
                    fn ($option): string => trim((string) $option),
                    (array) ($question['options'] ?? []),
                )), 0, 5)),
            ])
            ->values()
            ->all();

        if ($questions === []) {
            return 'No question given. Ask at least one question, or continue without asking.';
        }

        $this->run->job->update(['questions' => $questions]);
        $this->run->progress(GenerationStep::Asking);

        return 'Questions sent to the user. Stop here; you will continue with the answers.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'questions' => $schema->array()->min(1)->max(2)->items($schema->object([
                'question' => $schema->string()->required(),
                'options' => $schema->array()->max(5)->items($schema->string())->description('Suggested answers, optional.'),
            ]))->required(),
        ];
    }
}
