<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;

class DashboardService
{
    private const WEEK_LABELS = ['S', 'S', 'R', 'K', 'J', 'S', 'M'];

    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user, bool $demo = false): array
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $firstName = explode(' ', trim($user->name))[0] ?: $user->name;

        return $demo
            ? $this->demo($firstName, $today)
            : $this->real($firstName, $today);
    }

    /**
     * No problems exist yet, so every metric starts empty.
     *
     * @return array<string, mixed>
     */
    private function real(string $firstName, CarbonImmutable $today): array
    {
        $todayIndex = $today->dayOfWeekIso - 1;
        $statuses = [];

        for ($i = 0; $i < 7; $i++) {
            $statuses[] = $i < $todayIndex ? 'missed' : ($i === $todayIndex ? 'today' : 'upcoming');
        }

        return [
            'firstName' => $firstName,
            'today' => $today->toDateString(),
            'streak' => [
                'current' => 0,
                'todayDone' => false,
                'week' => $this->week($today, $statuses),
            ],
            'stats' => ['solved' => 0, 'averageScore' => null],
            'continueAttempt' => null,
            'recentProblems' => [],
        ];
    }

    /**
     * Sample data from the Figma frames, for local review only.
     *
     * @return array<string, mixed>
     */
    private function demo(string $firstName, CarbonImmutable $today): array
    {
        $url = route('app.problems.index');

        return [
            'firstName' => $firstName,
            'today' => $today->toDateString(),
            'streak' => [
                'current' => 5,
                'todayDone' => false,
                'week' => $this->week($today, array_map(
                    fn (int $i): string => $i < $today->dayOfWeekIso - 1 ? 'done' : ($i === $today->dayOfWeekIso - 1 ? 'today' : 'upcoming'),
                    range(0, 6),
                )),
            ],
            'stats' => ['solved' => 12, 'averageScore' => 74],
            'continueAttempt' => [
                'title' => 'BFS Grid Terpendek',
                'topic' => 'Graph',
                'difficulty' => 'sedang',
                'passed' => 5,
                'total' => 8,
                'tests' => ['passed', 'passed', 'passed', 'passed', 'passed', 'failed', 'failed', 'pending'],
                'submitCount' => 2,
                'startedAt' => now()->subMinutes(14)->toISOString(),
                'url' => $url,
            ],
            'recentProblems' => [
                ['id' => 1, 'title' => 'Hapus Node Bernilai X', 'topic' => 'Linked list', 'difficulty' => 'mudah', 'attemptCount' => 2, 'status' => 'passed', 'score' => 78, 'url' => $url],
                ['id' => 2, 'title' => 'Stack Kurung Seimbang', 'topic' => 'Stack', 'difficulty' => 'sedang', 'attemptCount' => 1, 'status' => 'gave_up', 'score' => 20, 'url' => $url],
                ['id' => 3, 'title' => 'BFS Grid Terpendek', 'topic' => 'Graph', 'difficulty' => 'sedang', 'attemptCount' => 1, 'status' => 'in_progress', 'score' => null, 'url' => $url],
            ],
        ];
    }

    /**
     * @param  list<string>  $statuses
     * @return list<array{date: string, label: string, status: string}>
     */
    private function week(CarbonImmutable $today, array $statuses): array
    {
        $monday = $today->startOfWeek();

        return array_map(fn (int $i): array => [
            'date' => $monday->addDays($i)->toDateString(),
            'label' => self::WEEK_LABELS[$i],
            'status' => $statuses[$i],
        ], range(0, 6));
    }
}
