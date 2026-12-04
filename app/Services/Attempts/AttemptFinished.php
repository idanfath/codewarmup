<?php

namespace App\Services\Attempts;

use RuntimeException;

/** The attempt has ended and is locked (SRS 6.6): nothing about it changes any more. */
class AttemptFinished extends RuntimeException {}
