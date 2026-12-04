<?php

namespace Tests;

use App\Ai\Agents\ReviewChat;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        Storage::fake('s3-private');

        // The review page starts the AI review on its own; tests never reach the real model.
        ReviewChat::fake();
    }
}
