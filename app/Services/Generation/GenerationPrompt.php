<?php

namespace App\Services\Generation;

use App\Enums\MaterialParseStatus;
use App\Models\GenerationJob;
use App\Models\Material;
use App\Models\Problem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The user-turn prompts of a generation: the first one (description,
 * materials, earlier problems) and the follow-up with the user's answers.
 */
class GenerationPrompt
{
    /** Material text placed in the first prompt; the rest is one read_material away. */
    public const MATERIAL_BUDGET = 30_000;

    public function first(GenerationJob $job): string
    {
        return implode("\n\n", array_filter([
            "## Request from the user\n".(trim($job->description) ?: '(No description: base the problem on the attached material.)'),
            "## Language\nThe user chose {$job->language->label()} (language: {$job->language->value}).",
            $this->materials($job),
            $this->previousProblems($job),
            'Write the problem now. Ask the user only if something essential is missing.',
        ]));
    }

    public function answers(GenerationJob $job): string
    {
        $lines = [];

        foreach ($job->questions ?? [] as $i => $question) {
            $lines[] = "Q: {$question['question']}\nA: ".trim((string) ($job->answers[$i] ?? ''));
        }

        $next = $job->questionRoundsLeft() > 0
            ? 'Read the answers closely. If the user hands the choice back while wanting a say, for example "coba pikir dulu", "pikir lagi", "menurutmu gimana?", "saranin dong" or "bingung", '
                .'think it through and call ask_user again with 2–3 concrete problem ideas (a one-line pitch each) before writing anything. '
                .'If the answers settle what to write, continue and write the problem.'
            : 'Continue and write the problem; you cannot ask again, so make any remaining choice yourself.';

        return "The user answered your questions:\n\n".implode("\n\n", $lines)
            ."\n\n{$next} Images you viewed before are no longer shown; view them again if you need them.";
    }

    private function materials(GenerationJob $job): ?string
    {
        $materials = $job->materials->values();

        if ($materials->isEmpty()) {
            return null;
        }

        $list = $materials->map(fn (Material $material, int $i): string => sprintf(
            '- File %d: %s (%s, %s)',
            $i + 1,
            $material->pivot->file_name,
            $material->isPdf() ? $material->pageCount().' pages' : 'photo',
            $material->parse_status === MaterialParseStatus::Parsed ? 'parsed' : 'no parsed text, use view_material',
        ));

        [$excerpt, $complete] = $this->excerpt($materials, $job->description);

        return "## Attached materials\nBase the problem on these. Read more with read_material; look at figures or unclear parts with view_material.\n"
            .$list->implode("\n")
            ."\n\n".($complete ? "Full parsed text:\n\n" : "Pages that best match the request (not everything):\n\n")
            .$excerpt;
    }

    /**
     * All parsed pages when they fit the budget; otherwise the pages sharing
     * the most words with the description (SRS 6.2 step 5), in file order.
     *
     * @param  Collection<int, Material>  $materials
     * @return array{0: string, 1: bool}
     */
    private function excerpt(Collection $materials, string $description): array
    {
        $pages = [];

        foreach ($materials as $i => $material) {
            if ($material->parse_status !== MaterialParseStatus::Parsed) {
                continue;
            }

            foreach ($material->pages ?? [] as $page) {
                $pages[] = ['file' => $i + 1, 'page' => $page['page'], 'markdown' => (string) $page['markdown']];
            }
        }

        $total = array_sum(array_map(fn (array $page): int => mb_strlen($page['markdown']), $pages));
        $complete = $total <= self::MATERIAL_BUDGET;

        if (! $complete) {
            $words = array_unique(array_filter(
                preg_split('/[^\p{L}\p{N}]+/u', Str::lower($description)),
                fn (string $word): bool => mb_strlen($word) >= 4,
            ));
            $scored = array_map(fn (array $page, int $order): array => $page + [
                'order' => $order,
                'score' => array_sum(array_map(fn (string $word): int => substr_count(Str::lower($page['markdown']), $word), $words)),
            ], $pages, array_keys($pages));

            usort($scored, fn (array $a, array $b): int => [$b['score'], $a['order']] <=> [$a['score'], $b['order']]);

            $chosen = [];
            $used = 0;

            foreach ($scored as $page) {
                if ($used + mb_strlen($page['markdown']) <= self::MATERIAL_BUDGET) {
                    $chosen[] = $page;
                    $used += mb_strlen($page['markdown']);
                }
            }

            usort($chosen, fn (array $a, array $b): int => $a['order'] <=> $b['order']);
            $pages = $chosen;
        }

        return [implode("\n\n", array_map(
            fn (array $page): string => "=== File {$page['file']}, page {$page['page']} ===\n{$page['markdown']}",
            $pages,
        )), $complete];
    }

    /**
     * Up to 30 of the user's latest problems, those whose topics the request
     * mentions first (SRS F-24), so the agent picks an idea not done before.
     */
    private function previousProblems(GenerationJob $job): string
    {
        $description = Str::lower($job->description);
        $problems = $job->user->problems()->latest()->limit(100)
            ->get(['id', 'title', 'difficulty', 'topics', 'idea_summary', 'created_at'])
            ->sortByDesc(fn (Problem $problem): int => collect($problem->topics)
                ->filter(fn (string $topic): bool => str_contains($description, Str::lower($topic)))->count())
            ->take((int) config('ai.generation.previous_problems'));

        if ($problems->isEmpty()) {
            return "## The user's earlier problems\nNone yet.";
        }

        return "## The user's earlier problems\nDo not repeat these ideas; pick a different variation.\n"
            .$problems->map(fn (Problem $problem): string => sprintf(
                '- %s [%s; %s]: %s',
                $problem->title,
                $problem->difficulty->value,
                implode(', ', $problem->topics),
                $problem->idea_summary,
            ))->implode("\n");
    }
}
