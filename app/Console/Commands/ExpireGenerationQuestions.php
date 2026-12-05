<?php

namespace App\Console\Commands;

use App\Enums\GenerationStatus;
use App\Models\GenerationJob;
use App\Services\Generation\GenerationService;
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
    public function handle(GenerationService $generations): int
    {
        $jobs = GenerationJob::where('status', GenerationStatus::AwaitingAnswer)
            ->where('answer_deadline', '<', now())
            ->get();

        foreach ($jobs as $job) {
            $job->update(['status' => GenerationStatus::Expired, 'finished_at' => now()]);
            $generations->notifyExpired($job);
        }

        $expired = $jobs->count();

        $this->info("Expired {$expired} generation(s).");

        return self::SUCCESS;
    }
}
