<?php

namespace App\Console\Commands;

use App\Actions\Account\DeleteAccountAction;
use App\Models\AiUsageLog;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Removes everything demo:seed made: the demo and judge accounts (with their problems,
 * attempts, chats and moderation copies), their AI usage rows and the demo
 * admin notifications. Real accounts are untouched.
 */
#[Signature('demo:clear')]
#[Description('Remove the demo accounts and everything they made.')]
class DemoClearCommand extends Command
{
    public function handle(DeleteAccountAction $deleteAccount): int
    {
        $users = User::query()
            ->where('email', 'like', '%@'.DemoSeeder::EMAIL_DOMAIN)
            ->orWhereIn('email', [DemoSeeder::JURY_EMAIL, DemoSeeder::JURY_ADMIN_EMAIL])
            ->get();

        AiUsageLog::query()->whereIn('user_id', $users->modelKeys())->delete();
        $users->each(fn (User $user) => $deleteAccount->handle($user));
        Notification::query()->whereIn('title', DemoSeeder::NOTIFICATION_TITLES)->get()->each->delete();

        $this->info("Removed {$users->count()} demo accounts.");

        return self::SUCCESS;
    }
}
