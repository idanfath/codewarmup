<?php

namespace App\Actions\Account;

use App\Models\User;
use App\Services\UserAvatarService;
use Illuminate\Support\Facades\DB;

class DeleteAccountAction
{
    public function __construct(private UserAvatarService $avatars) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->avatars->remove($user);

            DB::table('notification_recipients')->where('user_id', $user->id)->delete();
            DB::table('notifications')->where('created_by', $user->id)->update(['created_by' => null]);

            // TODO(F-23): also remove the user's problems, attempts, reviews and material files here.

            $user->delete();
        });
    }
}
