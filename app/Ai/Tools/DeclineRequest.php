<?php

namespace App\Ai\Tools;

use App\Services\Generation\GenerationRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Ends the generation without a problem when the request cannot be served
 * (several files, a GUI, file or network access). The agent must offer a
 * supported version through ask_user first, unless the request has nothing
 * usable at all.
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
            .'Use it only after ask_user offered a supported version and the user still wants the unsupported one, '
            .'or when the request has nothing usable at all (set no_usable_request). The reason is shown to the user.';
    }

    public function handle(Request $request): Stringable|string
    {
        $reason = trim((string) ($request['reason'] ?? ''));

        if ($reason === '') {
            return 'Give the reason the user will read.';
        }

        if ($this->run->job->answers === null && ! ($request['no_usable_request'] ?? false)) {
            return 'Ask the user first with ask_user and offer a supported version of the request. '
                .'Decline without asking only when the request has nothing usable (set no_usable_request).';
        }

        $this->run->declineReason = mb_substr($reason, 0, 1000);

        return 'The generation is stopped. Stop here.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reason' => $schema->string()->description('Indonesian, addressed to the user as "kamu": what is not supported and what kind of request would work.')->required(),
            'no_usable_request' => $schema->boolean()->description('True only when the request has no usable content (empty, random text), so there is nothing to ask about.'),
        ];
    }
}
