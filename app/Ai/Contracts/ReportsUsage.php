<?php

namespace App\Ai\Contracts;

use App\Enums\AiFeature;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * An agent whose provider calls are written to the AI usage log
 * (App\Listeners\RecordAgentUsage).
 */
interface ReportsUsage
{
    public function usageFeature(): AiFeature;

    /** Who the call was for. */
    public function usageUser(): ?User;

    /** The generation job or attempt it belongs to. */
    public function usageSubject(): ?Model;
}
