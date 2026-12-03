<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function index(): RedirectResponse
    {
        return to_route('app.settings');
    }

    public function updatePassword(UpdateAccountPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill([
            'password' => $request->validated('password'),
            'password_changed_at' => now(),
            // Invalidate "Ingat saya" cookies on other devices.
            'remember_token' => Str::random(60),
        ])->save();

        // auth.session logs out other sessions whose stored password hash no
        // longer matches; keep this session by storing the new hash.
        $request->session()->put('password_hash_'.Auth::getDefaultDriver(), $user->getAuthPassword());

        return back()->with('success', 'Password berhasil disimpan.');
    }
}
