<?php

namespace App\Listeners;

use App\Ai\Contracts\ReportsUsage;
use App\Services\Ai\AiUsageRecorder;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Responses\Data\ProviderToolCall;

/**
 * Logs every provider call (one agent step) of the agents that report
 * usage: tokens from the step, plus the Google searches Gemini ran in it.
 */
class RecordAgentUsage
{
    public function __construct(private readonly AiUsageRecorder $recorder) {}

    public function handle(StepCompleted $event): void
    {
        $agent = $event->agent;

        if (! $agent instanceof ReportsUsage) {
            return;
        }

        $this->recorder->text(
            $agent->usageFeature(),
            $event->model,
            $event->response->usage,
            $agent->usageUser(),
            $agent->usageSubject(),
            $this->searches($event->response->providerToolCalls),
        );
    }

    /**
     * Each search call may run several queries; each query is billed.
     *
     * @param  list<ProviderToolCall>  $calls
     */
    private function searches(array $calls): int
    {
        return collect($calls)
            ->filter(fn (ProviderToolCall $call): bool => $call->type === 'google_search' && str_ends_with((string) ($call->data['type'] ?? ''), '_call'))
            ->sum(fn (ProviderToolCall $call): int => max(1, count($call->data['arguments']['queries'] ?? [])));
    }
}
