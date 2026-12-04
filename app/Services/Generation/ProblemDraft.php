<?php

namespace App\Services\Generation;

use App\Enums\Difficulty;
use App\Enums\ProgrammingLanguage;

/**
 * A problem as the agent submits it (SRS 6.3), before validation. Built
 * leniently from the tool arguments; DraftValidator reports what is missing.
 */
final readonly class ProblemDraft
{
    /**
     * @param  list<string>  $topics
     * @param  list<string>  $hints
     * @param  list<DraftTest>  $tests
     */
    public function __construct(
        public string $title,
        public ?Difficulty $difficulty,
        public array $topics,
        public string $ideaSummary,
        public string $statementMd,
        public array $hints,
        public string $editorialMd,
        public string $referenceSolution,
        public string $bruteForceSolution,
        public array $tests,
        public ?ProgrammingLanguage $editorLanguage = null,
        public string $editorLanguageReason = '',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $strings = fn (mixed $list): array => is_array($list)
            ? array_values(array_map('strval', array_filter($list, 'is_scalar')))
            : [];

        return new self(
            title: trim((string) ($data['title'] ?? '')),
            difficulty: is_string($data['difficulty'] ?? null) ? Difficulty::tryFrom($data['difficulty']) : null,
            topics: array_values(array_filter(array_map('trim', $strings($data['topics'] ?? null)))),
            ideaSummary: trim((string) ($data['idea_summary'] ?? '')),
            statementMd: trim((string) ($data['statement_md'] ?? '')),
            hints: array_map('trim', $strings($data['hints'] ?? null)),
            editorialMd: trim((string) ($data['editorial_md'] ?? '')),
            referenceSolution: (string) ($data['reference_solution'] ?? ''),
            bruteForceSolution: (string) ($data['brute_force_solution'] ?? ''),
            tests: array_values(array_map(
                fn (array $test): DraftTest => DraftTest::fromArray($test),
                array_filter(is_array($data['tests'] ?? null) ? $data['tests'] : [], 'is_array'),
            )),
            editorLanguage: is_string($data['editor_language'] ?? null) ? ProgrammingLanguage::tryFrom($data['editor_language']) : null,
            editorLanguageReason: trim((string) ($data['editor_language_reason'] ?? '')),
        );
    }

    /**
     * The text embedded for the duplicate check (6.4 step 9).
     */
    public function embeddingText(): string
    {
        return $this->title."\n".implode(', ', $this->topics)."\n\n".$this->statementMd;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'difficulty' => $this->difficulty?->value,
            'topics' => $this->topics,
            'idea_summary' => $this->ideaSummary,
            'statement_md' => $this->statementMd,
            'hints' => $this->hints,
            'editorial_md' => $this->editorialMd,
            'reference_solution' => $this->referenceSolution,
            'brute_force_solution' => $this->bruteForceSolution,
            'tests' => array_map(fn (DraftTest $test): array => $test->toArray(), $this->tests),
            'editor_language' => $this->editorLanguage?->value,
            'editor_language_reason' => $this->editorLanguageReason,
        ];
    }
}
