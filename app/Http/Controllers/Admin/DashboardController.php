<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewModerationCase;
use App\Services\Admin\AdminStats;
use App\Services\Admin\SystemStatus;
use Inertia\Inertia;
use Inertia\Response;

/** The admin's first page: today and this week at a glance. */
class DashboardController extends Controller
{
    public function index(AdminStats $stats, SystemStatus $system): Response
    {
        return Inertia::render('admin/dashboard', [
            ...$stats->overview(),
            'system' => Inertia::defer(fn (): array => $system->summary()),
            'openModerationCases' => ReviewModerationCase::query()->whereNull('reviewed_at')->count(),
        ]);
    }
}
