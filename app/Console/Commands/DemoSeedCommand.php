<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Fills the app with demo accounts and a month of activity (see DemoSeeder).
 * Runs demo:clear first, so it can be run again to refresh the dates.
 */
#[Signature('demo:seed')]
#[Description('Create demo accounts with a month of activity (replaces earlier demo data).')]
class DemoSeedCommand extends Command
{
    public function handle(): int
    {
        $this->call('demo:clear');
        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
