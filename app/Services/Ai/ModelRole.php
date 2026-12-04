<?php

namespace App\Services\Ai;

/**
 * A text-generation task. Each role reads its model and thinking level from
 * config('ai.roles'), so neither is hardcoded in an agent.
 */
enum ModelRole: string
{
    case Generate = 'generate';
    case Chat = 'chat';

    public function model(): string
    {
        return (string) config("ai.roles.{$this->value}.model");
    }

    public function thinking(): ?string
    {
        $level = config("ai.roles.{$this->value}.thinking");

        return filled($level) ? (string) $level : null;
    }

    /**
     * Gemini request options for this role (merged into the Interactions body).
     *
     * @return array<string, mixed>
     */
    public function providerOptions(): array
    {
        $thinking = $this->thinking();

        // Thought summaries feed the generation progress page (they cost no extra calls).
        return $thinking === null ? [] : ['generation_config' => ['thinking_level' => $thinking, 'thinking_summaries' => 'auto']];
    }
}
