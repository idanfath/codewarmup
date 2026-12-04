<?php

namespace App\Ai\Tools;

use App\Services\Generation\GenerationRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Ends the generation without a problem when the request cannot be served
 * (several files, a GUI, file or network access, or nothing usable). The
 * agent must ask first through ask_user, so a typo or a fixable request
 * never ends the generation by itself.
 */
class DeclineRequest implements Tool
{
    public function __construct(private readonly GenerationRun $run) {}

    public function name(): string
    {
        return 'decline_request';
    }

    public function description(): Stringable|string
    {
        return 'Stop the generation without a problem, because the request cannot be made into a supported problem. '
            .'Use it only after ask_user, when the answer still insists on something unsupported or still gives nothing usable. '
            .'The reason is shown to the user.';
    }

    public function handle(Request $request): Stringable|string
    {
        $reason = trim((string) ($request['reason'] ?? ''));

        if ($reason === '') {
            return 'Give the reason the user will read.';
        }

        if ($this->run->job->answers === null) {
            return 'Ask the user first with ask_user: offer a supported version, or for an unclear request ask what they want to practise. '
                .'Decline only if the answer still does not work.';
        }

        $this->run->declineReason = mb_substr($reason, 0, 1000);

        return 'The generation is stopped. Stop here.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reason' => $schema->string()->description('Indonesian, addressed to the user as "kamu": what is not supported and what kind of request would work.')->required(),
        ];
    }
}
