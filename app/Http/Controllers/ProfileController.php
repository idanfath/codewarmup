<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\UserAvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request, UserAvatarService $avatarService): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $newAvatar = null;

        try {
            DB::transaction(function () use ($request, $user, $validated, $avatarService, &$newAvatar): void {
                $user->update(Arr::only($validated, ['name']));

                if ($request->hasFile('avatar')) {
                    $newAvatar = $avatarService->upload($user, $request->file('avatar'));
                } elseif ($request->boolean('remove_avatar')) {
                    $avatarService->remove($user);
                }
            });
        } catch (\Throwable $exception) {
            if ($newAvatar !== null) {
                Storage::disk('s3')->delete($newAvatar);
            }

            throw $exception;
        }

        return to_route('app.settings')->with('success', 'Profil berhasil diperbarui.');
    }
}
