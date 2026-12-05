<?php

namespace App\Services\Review;

use App\Enums\AttemptStatus;
use App\Enums\MaterialParseStatus;
use App\Models\Attempt;
use App\Models\HintEvent;
use App\Models\Material;
use App\Models\Snapshot;
use Illuminate\Support\Collection;

/**
 * Everything the review chat knows about one finished attempt (SRS 6.6):
 * the problem with its editorial and solutions, every submit (the last in
 * full, earlier ones as diffs) with its test results, the hints opened and
 * the attached material. Other attempts are left out.
 *
 * Only for finished attempts: it contains the solutions.
 */
class ReviewContext
{
    /** Most material text put in the context; the rest is cut. */
    private const MATERIAL_BUDGET = 40_000;

    /** Longest input or output of a failed test shown. */
    private const FAILURE_CHARS = 600;

    public function __construct(private readonly Attempt $attempt) {}

    /**
     * Materials of the problem, numbered from 1 in upload order; the number
     * is what [[file:N#pP]] references use.
     *
     * @return Collection<int, Material>
     */
    public static function materials(Attempt $attempt): Collection
    {
        return $attempt->problem->materials()
            ->orderByPivot('position')
            ->get()
            ->values()
            ->keyBy(fn (Material $material, int $index): int => $index + 1);
    }

    public function render(): string
    {
        $attempt = $this->attempt;
        $problem = $attempt->problem;
        $snapshots = $attempt->snapshots()->get();

        $sections = [
            "# Problem: {$problem->title}\nDifficulty: {$problem->difficulty->value}. Topics: ".implode(', ', $problem->topics).".\n\n{$problem->statement_md}",
            "# Editorial\n{$problem->editorial_md}",
            "# Reference solution ({$problem->language->label()})\n```{$problem->language->value}\n{$problem->reference_solution}\n```",
        ];

        if (filled($problem->brute_force_solution)) {
            $sections[] = "# Brute-force solution ({$problem->language->label()}, slow but obviously correct)\n```{$problem->language->value}\n{$problem->brute_force_solution}\n```";
        }

        $sections[] = $this->outcome($snapshots->count());
        $sections[] = $this->submits($snapshots);
        $sections[] = $this->hints();

        $material = $this->material();

        if ($material !== null) {
            $sections[] = $material;
        }

        return implode("\n\n", $sections);
    }

    /**
     * This attempt's own record (outcome, submits, hints) without the
     * problem or its solutions: how the tutor reads an earlier attempt.
     */
    public function attemptRecord(): string
    {
        $snapshots = $this->attempt->snapshots()->get();

        return implode("\n\n", [
            $this->outcome($snapshots->count()),
            $this->submits($snapshots, citable: false),
            $this->hints(),
        ]);
    }

    private function outcome(int $submitCount): string
    {
        $attempt = $this->attempt;
        $breakdown = $attempt->score_breakdown;
        $status = $attempt->status === AttemptStatus::Passed ? 'PASSED (all tests)' : 'GAVE UP';
        $minutes = $attempt->finished_at ? max(1, (int) round($attempt->started_at->diffInMinutes($attempt->finished_at))) : null;

        $lines = [
            '# Attempt outcome',
            "Attempt number {$attempt->number} on this problem. Result: {$status}. Score: {$attempt->score}/100.",
            "Submits: {$submitCount}. Hints opened: {$attempt->hintEvents()->count()} of ".count($attempt->problem->hints).'.',
        ];

        if ($minutes !== null) {
            $lines[] = "Time spent: about {$minutes} minutes.";
        }

        if (is_array($breakdown)) {
            $lines[] = "Score breakdown: base {$breakdown['base']}, hint penalty {$breakdown['hint_penalty']}, failed-submit penalty {$breakdown['submit_penalty']}.";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, Snapshot>  $snapshots
     */
    private function submits(Collection $snapshots, bool $citable = true): string
    {
        if ($snapshots->isEmpty()) {
            return "# Submits\nNone: the user gave up before submitting any code.";
        }

        $blocks = [$citable
            ? '# Submits (numbered from 1; the first and last in full, the others as changes; line numbers are what [[snap:N#L..]] and [[fix:N#L..]] cite)'
            : '# Submits of this earlier attempt (numbered from 1; the first and last in full, the others as changes). Cards ([[snap]], [[fix]], [[diff]]) only cite the current attempt, so quote code from here in normal fenced blocks.'];
        $previous = null;
        $last = $snapshots->last();

        foreach ($snapshots as $snapshot) {
            $header = "## Submit {$snapshot->number} ({$snapshot->language->label()}): {$snapshot->passed_tests}/{$snapshot->total_tests} tests passed";
            $results = $this->results($snapshot);

            $parts = [];
            $comparable = $previous !== null && $previous->language === $snapshot->language;

            if ($comparable) {
                $parts[] = "Changes from submit {$previous->number} (- removed, + added, new line numbers):\n```\n".LineDiff::render($previous->code, $snapshot->code)."\n```";
            }

            // The first and the last submit in full; the ones between only as changes.
            if (! $comparable || $snapshot->is($last)) {
                $parts[] = "Full code:\n```\n".LineDiff::numbered($snapshot->code)."\n```";
            }

            $code = implode("\n", $parts);

            $blocks[] = "{$header}\n{$results}\n{$code}";
            $previous = $snapshot;
        }

        return implode("\n\n", $blocks);
    }

    private function results(Snapshot $snapshot): string
    {
        $verdicts = collect($snapshot->test_results)
            ->map(fn (array $result, int $index): string => ($index + 1).':'.$result['verdict'])
            ->implode(' ');

        $text = "Test verdicts: {$verdicts}";
        $failure = $snapshot->first_failure;

        if (is_array($failure)) {
            $text .= "\nFirst failed test #{$failure['position']} ({$failure['verdict']}):"
                ."\ninput:\n".$this->clip($failure['input'] ?? '')
                ."\nexpected:\n".$this->clip($failure['expected'] ?? '')
                ."\nactual:\n".$this->clip($failure['actual'] ?? '');

            if (filled($failure['stderr'] ?? null)) {
                $text .= "\nstderr:\n".$this->clip($failure['stderr']);
            }
        }

        return $text;
    }

    private function hints(): string
    {
        $hints = $this->attempt->problem->hints;
        $events = $this->attempt->hintEvents;

        if ($events->isEmpty()) {
            return "# Hints opened\nNone.";
        }

        return "# Hints opened\n".$events->map(fn (HintEvent $event): string => "- Hint {$event->level} after {$event->after_submits} submit(s): ".($hints[$event->level - 1] ?? ''))->implode("\n");
    }

    private function material(): ?string
    {
        $materials = self::materials($this->attempt);

        if ($materials->isEmpty()) {
            return null;
        }

        $blocks = ['# Course material the problem was made from (cite a page with [[file:N#pP]])'];
        $used = 0;

        foreach ($materials as $number => $material) {
            $name = $material->pivot->file_name;
            $kind = $material->isPdf() ? "PDF, {$material->pageCount()} pages" : 'photo, page 1 only';
            $blocks[] = "## File {$number}: {$name} ({$kind})";

            if ($material->parse_status !== MaterialParseStatus::Parsed) {
                $blocks[] = '(no parsed text)';

                continue;
            }

            foreach ($material->pages ?? [] as $page) {
                $markdown = (string) ($page['markdown'] ?? '');

                if ($used + mb_strlen($markdown) > self::MATERIAL_BUDGET) {
                    $blocks[] = '(the rest of the material is cut for length)';

                    break 2;
                }

                $used += mb_strlen($markdown);
                $blocks[] = "### File {$number}, page {$page['page']}\n{$markdown}";
            }
        }

        return implode("\n\n", $blocks);
    }

    private function clip(string $text): string
    {
        return mb_strlen($text) > self::FAILURE_CHARS ? mb_substr($text, 0, self::FAILURE_CHARS).'…(cut)' : $text;
    }
}
