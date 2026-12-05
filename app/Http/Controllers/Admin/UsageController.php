<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** AI usage and estimated cost over the last 7, 30 or 90 days. */
class UsageController extends Controller
{
    private const PERIODS = [7, 30, 90];

    public function index(Request $request, AdminStats $stats): Response
    {
        $days = in_array($request->integer('days'), self::PERIODS, true) ? $request->integer('days') : 30;

        return Inertia::render('admin/usage', [
            'usage' => $stats->usage($days),
            'periods' => self::PERIODS,
        ]);
    }
}
