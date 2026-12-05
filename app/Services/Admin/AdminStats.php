<?php

namespace App\Services\Admin;

use App\Enums\AttemptStatus;
use App\Enums\GenerationStatus;
use App\Enums\ReviewMessageRole;
use App\Enums\UserRole;
use App\Models\AiUsageLog;
use App\Models\Attempt;
use App\Models\GenerationJob;
use App\Models\ReviewMessage;
use App\Models\User;
use App\Services\Generation\GenerationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Counts for the admin area. Numbers only: no prompts, problems, code or
 * chat text (the moderation copies are the one exception, kept apart).
 */
class AdminStats
{
    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $today = CarbonImmutable::today();
        $week = $today->subDays(6);

        return [
            'users' => [
                'total' => User::query()->where('role', UserRole::User)->count(),
                'newThisWeek' => User::query()->where('role', UserRole::User)->where('created_at', '>=', $week)->count(),
                'activeToday' => $this->activeUsers($today),
                'activeThisWeek' => $this->activeUsers($week),
                'testers' => User::query()->where('is_tester', true)->get()->filter->isTester()->count(),
                'banned' => User::query()->where('is_banned', true)->count(),
            ],
            'generations' => [
                'today' => $this->generationCounts($today),
                'week' => $this->generationCounts($week),
            ],
            'attempts' => [
                'today' => $this->attemptCounts($today),
                'week' => $this->attemptCounts($week),
            ],
            'reviewQuestions' => [
                'today' => $this->reviewQuestions($today),
                'week' => $this->reviewQuestions($week),
            ],
            'cost' => [
                'today' => $this->cost(AiUsageLog::query()->where('created_at', '>=', $today)),
                'month' => $this->cost(AiUsageLog::query()->where('created_at', '>=', $today->startOfMonth())),
                'daily' => $this->dailyCost($today->subDays(13)),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function usage(int $days): array
    {
        $from = CarbonImmutable::today()->subDays($days - 1);
        $logs = fn (): Builder => AiUsageLog::query()->where('created_at', '>=', $from);

        $totals = $logs()->selectRaw('count(*) as calls, sum(input_tokens) as input, sum(cached_tokens) as cached, sum(output_tokens) as output, sum(thinking_tokens) as thinking, sum(web_searches) as searches, sum(audio_seconds) as audio, sum(pages) as pages, sum(cost_usd) as cost, sum(case when tester then cost_usd else 0 end) as tester_cost')->first();

        return [
            'days' => $days,
            'totals' => [
                'calls' => (int) $totals->calls,
                'inputTokens' => (int) $totals->input,
                'cachedTokens' => (int) $totals->cached,
                'outputTokens' => (int) $totals->output,
                'thinkingTokens' => (int) $totals->thinking,
                'webSearches' => (int) $totals->searches,
                'audioSeconds' => round((float) $totals->audio, 1),
                'pages' => (int) $totals->pages,
                'cost' => round((float) $totals->cost, 4),
                'testerCost' => round((float) $totals->tester_cost, 4),
            ],
            'byFeature' => $logs()
                ->selectRaw('feature, count(*) as calls, sum(input_tokens) as input, sum(output_tokens) as output, sum(cost_usd) as cost')
                ->groupBy('feature')
                ->orderByDesc('cost')
                ->get()
                ->map(fn ($row): array => [
                    'feature' => $row->feature->value,
                    'label' => $row->feature->label(),
                    'calls' => (int) $row->calls,
                    'inputTokens' => (int) $row->input,
                    'outputTokens' => (int) $row->output,
                    'cost' => round((float) $row->cost, 4),
                ])->all(),
            'byModel' => $logs()
                ->selectRaw('model, count(*) as calls, sum(input_tokens) as input, sum(cached_tokens) as cached, sum(output_tokens) as output, sum(cost_usd) as cost')
                ->groupBy('model')
                ->orderByDesc('cost')
                ->get()
                ->map(fn ($row): array => [
                    'model' => $row->model,
                    'calls' => (int) $row->calls,
                    'inputTokens' => (int) $row->input,
                    'cachedTokens' => (int) $row->cached,
                    'outputTokens' => (int) $row->output,
                    'cost' => round((float) $row->cost, 4),
                ])->all(),
            'daily' => $this->dailyCost($from),
            'topUsers' => $logs()
                ->whereNotNull('user_id')
                ->selectRaw('user_id, count(*) as calls, sum(cost_usd) as cost')
                ->groupBy('user_id')
                ->orderByDesc('cost')
                ->limit(10)
                ->with('user:id,name,email,is_tester,tester_until')
                ->get()
                ->map(fn ($row): array => [
                    'id' => $row->user_id,
                    'name' => $row->user?->name,
                    'email' => $row->user?->email,
                    'tester' => (bool) $row->user?->isTester(),
                    'calls' => (int) $row->calls,
                    'cost' => round((float) $row->cost, 4),
                ])->all(),
        ];
    }

    /**
     * Numbers about one user for the admin's user page.
     *
     * @return array<string, mixed>
     */
    public function user(User $user): array
    {
        $since = CarbonImmutable::today()->subDays(29);
        $usage = AiUsageLog::query()->where('user_id', $user->id);

        return [
            'problems' => $user->problems()->count(),
            'attempts' => $user->attempts()->count(),
            'passed' => $user->attempts()->where('status', AttemptStatus::Passed)->count(),
            'averageScore' => ($average = $user->attempts()->whereNot('status', AttemptStatus::Running)->avg('score')) === null ? null : (int) round((float) $average),
            'generations' => $user->generationJobs()->count(),
            'generationsFailed' => $user->generationJobs()->where('status', GenerationStatus::Failed)->count(),
            'reviewQuestions' => ReviewMessage::query()->where('role', ReviewMessageRole::User)->whereHas('attempt', fn ($query) => $query->where('user_id', $user->id))->count(),
            'warnings' => (int) $user->attempts()->sum('review_warnings'),
            'closedChats' => $user->attempts()->whereNotNull('review_closed_at')->count(),
            'costTotal' => round((float) (clone $usage)->sum('cost_usd'), 4),
            'cost30d' => round((float) (clone $usage)->where('created_at', '>=', $since)->sum('cost_usd'), 4),
            'byFeature' => (clone $usage)
                ->selectRaw('feature, count(*) as calls, sum(input_tokens + output_tokens) as tokens, sum(cost_usd) as cost')
                ->groupBy('feature')
                ->get()
                ->map(fn ($row): array => [
                    'label' => $row->feature->label(),
                    'calls' => (int) $row->calls,
                    'tokens' => (int) $row->tokens,
                    'cost' => round((float) $row->cost, 4),
                ])->all(),
            'lastActive' => collect([
                $user->attempts()->max('updated_at'),
                $user->generationJobs()->max('created_at'),
                $usage->max('created_at'),
            ])->filter()->map(fn ($at) => CarbonImmutable::parse($at))->max()?->toIso8601String(),
        ];
    }

    private function activeUsers(CarbonImmutable $since): int
    {
        return Attempt::query()->where('updated_at', '>=', $since)->select('user_id')
            ->union(GenerationJob::query()->where('created_at', '>=', $since)->select('user_id'))
            ->get()
            ->unique('user_id')
            ->count();
    }

    /**
     * @return array{started: int, succeeded: int, failed: int, declined: int, averageSeconds: int|null}
     */
    private function generationCounts(CarbonImmutable $since): array
    {
        $jobs = GenerationJob::query()->where('created_at', '>=', $since);
        $succeeded = (clone $jobs)->where('status', GenerationStatus::Succeeded)->whereNotNull('finished_at')->get(['created_at', 'finished_at']);

        return [
            'started' => (clone $jobs)->count(),
            'succeeded' => $succeeded->count(),
            'failed' => (clone $jobs)->where('status', GenerationStatus::Failed)->where(fn ($query) => $query->whereNull('failure_reason')->orWhere('failure_reason', '!=', GenerationService::DECLINED))->count(),
            'declined' => (clone $jobs)->where('failure_reason', GenerationService::DECLINED)->count(),
            'averageSeconds' => $succeeded->isEmpty() ? null : (int) round($succeeded->avg(fn (GenerationJob $job): float => $job->created_at->diffInSeconds($job->finished_at))),
        ];
    }

    /**
     * @return array{started: int, finished: int, passed: int}
     */
    private function attemptCounts(CarbonImmutable $since): array
    {
        return [
            'started' => Attempt::query()->where('started_at', '>=', $since)->count(),
            'finished' => Attempt::query()->where('finished_at', '>=', $since)->count(),
            'passed' => Attempt::query()->where('finished_at', '>=', $since)->where('status', AttemptStatus::Passed)->count(),
        ];
    }

    private function reviewQuestions(CarbonImmutable $since): int
    {
        return ReviewMessage::query()->where('role', ReviewMessageRole::User)->where('created_at', '>=', $since)->count();
    }

    /**
     * @param  Builder<AiUsageLog>  $logs
     */
    private function cost(Builder $logs): float
    {
        return round((float) $logs->sum('cost_usd'), 4);
    }

    /**
     * Cost per day from the given day to today, days without calls included.
     *
     * @return list<array{date: string, cost: float, calls: int}>
     */
    private function dailyCost(CarbonImmutable $from): array
    {
        $rows = AiUsageLog::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, sum(cost_usd) as cost, count(*) as calls')
            ->groupBy(DB::raw('date(created_at)'))
            ->get()
            ->keyBy('day');

        $days = [];

        for ($day = $from; $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $days[] = ['date' => $day->toDateString(), 'cost' => round((float) ($row->cost ?? 0), 4), 'calls' => (int) ($row->calls ?? 0)];
        }

        return $days;
    }
}
