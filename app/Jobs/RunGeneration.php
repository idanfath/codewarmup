<?php

namespace App\Jobs;

use App\Enums\GenerationStatus;
use App\Models\GenerationJob;
use App\Services\Generation\GenerationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One agent run of a generation: the first one, or the follow-up after the
 * user answered. Never retried, since a retry would pay for the model again.
 */
class RunGeneration implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public GenerationJob $generation)
    {
        $this->timeout = (int) config('ai.generation.timeout_seconds');
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return (string) $this->generation->id;
    }

    public function handle(GenerationService $service): void
    {
        $service->run($this->generation);
    }

    /**
     * A timeout or worker crash ends up here without reaching the service.
     */
    public function failed(?Throwable $exception): void
    {
        $generation = $this->generation->fresh();

        if (in_array($generation?->status, [GenerationStatus::Queued, GenerationStatus::Running], true)) {
            app(GenerationService::class)->fail($generation, GenerationService::ERROR);
        }
    }
}
