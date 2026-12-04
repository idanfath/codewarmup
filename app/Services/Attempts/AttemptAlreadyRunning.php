<?php

namespace App\Services\Attempts;

use App\Models\Attempt;
use RuntimeException;

/** The user already has a running attempt (SRS F-17). */
class AttemptAlreadyRunning extends RuntimeException
{
    public function __construct(public readonly Attempt $running)
    {
        parent::__construct('The user already has a running attempt.');
    }
}
