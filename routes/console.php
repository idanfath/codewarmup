<?php

use App\Models\ReviewModerationCase;
use App\Services\Admin\SystemStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Schedule::command('generations:expire')->everyMinute()->withoutOverlapping();

// The admin system page shows the scheduler as down when this is older than a few minutes.
Schedule::call(fn () => Cache::forever(SystemStatus::HEARTBEAT_KEY, now()->toIso8601String()))
    ->everyMinute()
    ->name('scheduler-heartbeat');

// Moderation copies are deleted after 90 days (ReviewModerationCase::prunable).
Schedule::command('model:prune', ['--model' => [ReviewModerationCase::class]])->daily();
