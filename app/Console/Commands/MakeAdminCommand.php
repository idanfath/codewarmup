<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:make-admin {email : Email of an existing account} {--revoke : Turn the admin back into a user account}')]
#[Description('Make an existing account an admin (verified), or revoke it. Admins are never made from the web.')]
class MakeAdminCommand extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No account with that email. Register it first, then run this again.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $user->update(['role' => UserRole::User]);
            $this->info("{$user->email} is a user account again.");

            return self::SUCCESS;
        }

        $user->forceFill(['role' => UserRole::Admin, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $this->info("{$user->email} is now an admin.");

        return self::SUCCESS;
    }
}
