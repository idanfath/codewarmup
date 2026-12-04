<?php

namespace App\Console\Commands;

use App\Enums\GenerationStatus;
use App\Models\GenerationJob;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Questions not answered within their deadline expire (SRS 6.3), which also
 * frees the user to start something else (F-17).
 */
#[Signature('generations:expire')]
#[Description('Expire generations whose questions were not answered in time.')]
class ExpireGenerationQuestions extends Command
{
    public function handle(): int
    {
        $expired = GenerationJob::where('status', GenerationStatus::AwaitingAnswer)
            ->where('answer_deadline', '<', now())
            ->update(['status' => GenerationStatus::Expired, 'finished_at' => now()]);

        $this->info("Expired {$expired} generation(s).");

        return self::SUCCESS;
    }
}
