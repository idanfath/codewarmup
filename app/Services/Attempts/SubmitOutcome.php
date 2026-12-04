<?php

namespace App\Services\Attempts;

use App\Models\Snapshot;

final readonly class SubmitOutcome
{
    public function __construct(
        /** The snapshot holding this code: a new one, or the last one when the code was unchanged. */
        public Snapshot $snapshot,
        /** The code equals the last submit, so nothing was run or stored. */
        public bool $unchanged,
        /** Every test passed and the attempt is now finished. */
        public bool $finished,
    ) {}
}
