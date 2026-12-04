<?php

namespace App\Services\Review;

use App\Models\Attempt;
use App\Models\Material;
use App\Models\Snapshot;
use Illuminate\Support\Collection;

/**
 * Cleans a finished review reply: takes the [[ask:...]] follow-up questions
 * out, and drops every attachment token that points at nothing (a submit,
 * line, file or page that does not exist). The text around a dropped token
 * stays.
 */
class ReviewReferences
{
    public const MAX_SUGGESTIONS = 3;

    private const SUGGESTION_CHARS = 160;

    /** @var Collection<int, Snapshot> keyed by submit number */
    private Collection $snapshots;

    /** @var Collection<int, Material> keyed by file number */
    private Collection $materials;

    public function __construct(Attempt $attempt)
    {
        $this->snapshots = $attempt->snapshots()->get()->keyBy('number');
        $this->materials = ReviewContext::materials($attempt);
    }

    /**
     * @return array{content: string, suggestions: list<string>}
     */
    public function clean(string $text): array
    {
        $suggestions = [];

        $text = preg_replace_callback('/\[\[ask:(.+?)\]\]/u', function (array $match) use (&$suggestions): string {
            $question = trim($match[1]);

            if ($question !== '' && count($suggestions) < self::MAX_SUGGESTIONS && ! in_array($question, $suggestions, true)) {
                $suggestions[] = mb_substr($question, 0, self::SUGGESTION_CHARS);
            }

            return '';
        }, $text) ?? $text;

        $text = preg_replace_callback('/\[\[([^\[\]\n]*)\]\]/u', fn (array $match): string => $this->isValid($match[1], $text, $match[0]) ? $match[0] : '', $text) ?? $text;

        // Tokens removed above leave blank lines behind.
        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);

        return ['content' => $text, 'suggestions' => $suggestions];
    }

    private function isValid(string $body, string $text, string $token): bool
    {
        if (preg_match('/^snap:(\d+)#L(\d+)(?:-(\d+))?$/', $body, $m)) {
            return $this->validLines((int) $m[1], (int) $m[2], (int) ($m[3] ?? $m[2]));
        }

        if (preg_match('/^fix:(\d+)#L(\d+)(?:-(\d+))?$/', $body, $m)) {
            // The corrected code must follow right after the token.
            $after = substr($text, (int) strpos($text, $token) + strlen($token));

            return $this->validLines((int) $m[1], (int) $m[2], (int) ($m[3] ?? $m[2]))
                && preg_match('/^\s*\n?\s*```/', $after) === 1;
        }

        if (preg_match('/^diff:(\d+)\.\.(\d+)$/', $body, $m)) {
            return $m[1] !== $m[2] && $this->snapshots->has((int) $m[1]) && $this->snapshots->has((int) $m[2]);
        }

        if (preg_match('/^file:(\d+)#p(\d+)$/', $body, $m)) {
            $material = $this->materials->get((int) $m[1]);

            return $material !== null && (int) $m[2] >= 1 && (int) $m[2] <= max(1, $material->pageCount());
        }

        return false;
    }

    private function validLines(int $submit, int $from, int $to): bool
    {
        $snapshot = $this->snapshots->get($submit);

        if ($snapshot === null || $from < 1 || $to < $from) {
            return false;
        }

        return $to <= substr_count(rtrim($snapshot->code, "\n"), "\n") + 1;
    }
}
