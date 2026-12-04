<?php

namespace App\Services\Review;

use RuntimeException;

/** A reply is still being written, or the chat cannot take another message. */
class ReviewBusy extends RuntimeException {}
