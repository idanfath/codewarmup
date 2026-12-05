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
        /** The problem's one language: solutions, judging and the student's editor. */
        public ProgrammingLanguage $language = ProgrammingLanguage::Python,
        /** The AI's starter for the student: input reading only. Empty when none. */
        public string $starterCode = '',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  ProgrammingLanguage  $language  used when the arguments name none (the job's language)
     */
    public static function fromArray(array $data, ProgrammingLanguage $language = ProgrammingLanguage::Python): self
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
            language: (is_string($data['language'] ?? null) ? ProgrammingLanguage::tryFrom($data['language']) : null) ?? $language,
            starterCode: (string) ($data['starter_code'] ?? ''),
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
            'language' => $this->language->value,
            'starter_code' => $this->starterCode,
        ];
    }
}
