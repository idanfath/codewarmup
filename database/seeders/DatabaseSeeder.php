<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Local test accounts (all with password "password") and their seed
     * problems. Never in production, where admin@example.com would be an open
     * door; there, make an admin with user:make-admin and use demo:seed.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipped: test accounts are not seeded in production. Use user:make-admin and demo:seed.');

            return;
        }

        $this->call([
            UserSeeder::class,
            ProblemSeeder::class,
        ]);
    }
}
