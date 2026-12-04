<?php

namespace App\Services\CodeRunner;

use RuntimeException;

/** The sandbox could not be reached or answered with an error (SRS NF-09). */
class RunnerUnavailable extends RuntimeException {}
