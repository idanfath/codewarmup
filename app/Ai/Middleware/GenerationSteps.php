<?php

namespace App\Ai\Middleware;

use App\Services\Generation\GenerationRun;
use Closure;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\ToolChoice;

/**
 * Steers each step of the generation agent:
 * - stops once a draft passed, the user was asked, or submissions ran out;
 * - every step must call a tool, so the run never ends on loose text;
 * - shows the images view_material queued, as a user message placed right
 *   after that tool result, and keeps showing them in later steps;
 * - on the last step whose tool calls still run, only submit_problem is left.
 */
class GenerationSteps
{
    /** Most images kept in the history; older views drop out first. */
    public const MAX_IMAGES = 16;

    /** @var array<int, list<array{label: string, image: Image}>> Images by the history position they were shown at. */
    private array $shown = [];

    public function __construct(
        private readonly GenerationRun $run,
        private readonly int $toolSteps,
    ) {}

    public function handle(PendingStep $step, Closure $next): mixed
    {
        // The SDK does not run tool calls made on its final step, so that step is never taken.
        if ($this->run->finished() || $step->isFinalStep) {
            return StepResult::stop();
        }

        if ($this->run->pendingImages !== []) {
            $this->shown[count($step->messages)] = $this->run->pendingImages;
            $this->run->pendingImages = [];
            $this->dropOldImages();
        }

        if ($this->shown !== []) {
            $step = $step->withMessages($this->withImages($step->messages));
        }

        $step = $step->number >= $this->toolSteps - 1
            ? $step->onlyTools('submit_problem')->withToolChoice(ToolChoice::tool('submit_problem'))
            : $step->withToolChoice(ToolChoice::required);

        return $next($step);
    }

    /**
     * @param  list<Message>  $messages
     * @return list<Message>
     */
    private function withImages(array $messages): array
    {
        $result = [];

        foreach ($messages as $position => $message) {
            if (isset($this->shown[$position])) {
                $result[] = $this->imageMessage($this->shown[$position]);
            }

            $result[] = $message;
        }

        if (isset($this->shown[count($messages)])) {
            $result[] = $this->imageMessage($this->shown[count($messages)]);
        }

        return $result;
    }

    /**
     * @param  list<array{label: string, image: Image}>  $images
     */
    private function imageMessage(array $images): UserMessage
    {
        return new UserMessage(
            'Images from view_material, in order: '.implode('; ', array_column($images, 'label')).'.',
            array_column($images, 'image'),
        );
    }

    private function dropOldImages(): void
    {
        while (array_sum(array_map('count', $this->shown)) > self::MAX_IMAGES && count($this->shown) > 1) {
            unset($this->shown[array_key_first($this->shown)]);
        }
    }
}
