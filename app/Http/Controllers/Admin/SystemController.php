<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\SystemStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;

/** Piston, queue, scheduler and the outside services, plus failed jobs. */
class SystemController extends Controller
{
    public function index(SystemStatus $system): Response
    {
        return Inertia::render('admin/system', [
            'status' => Inertia::defer(fn (): array => $system->details()),
        ]);
    }

    public function retry(string $uuid): RedirectResponse
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('success', 'Job dimasukkan lagi ke antrean.');
    }

    public function forget(string $uuid): RedirectResponse
    {
        Artisan::call('queue:forget', ['id' => $uuid]);

        return back()->with('success', 'Job gagal dihapus.');
    }
}
