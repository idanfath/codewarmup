<?php

namespace App\Services\Generation;

use App\Models\GenerationJob;
use RuntimeException;

/**
 * A generation is still active, so nothing else may start (SRS F-17).
 */
class GenerationInProgress extends RuntimeException
{
    public function __construct(public readonly GenerationJob $generation)
    {
        parent::__construct('A generation is already in progress.');
    }
}
