<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DashboardService $dashboard,
    ): Response {
        $demo = app()->isLocal() && $request->boolean('demo');

        return inertia('app/dashboard', [
            'dashboard' => fn (): array => $dashboard->forUser($request->user(), $demo),
        ]);
    }
}
