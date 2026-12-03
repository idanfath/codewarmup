<?php

namespace App\Http\Controllers;

use App\Actions\Account\DeleteAccountAction;
use App\Http\Requests\DeleteAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return inertia('app/settings', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'has_custom_avatar' => $user->avatar !== null,
            ],
            'security' => [
                'has_password' => filled($user->password),
                'password_changed_at' => $user->password_changed_at?->toISOString(),
                'google_linked' => filled($user->google_id),
            ],
        ]);
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccountAction $action): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $action->handle($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home')->with('success', 'Akun kamu sudah dihapus.');
    }
}
