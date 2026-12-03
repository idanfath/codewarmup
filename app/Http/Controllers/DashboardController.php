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
        return inertia('app/dashboard', [
            'dashboard' => fn (): array => $dashboard->for($request->user()),
        ]);
    }
}
