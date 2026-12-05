<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewModerationCase;
use App\Services\Review\ReviewModeration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Review chats the AI warned about or closed. Admins read only the copy
 * taken at that moment (ReviewModeration), never the rest of a chat.
 */
class ModerationController extends Controller
{
    public function index(Request $request): Response
    {
        $show = $request->string('show')->value() === 'all' ? 'all' : 'open';

        $cases = ReviewModerationCase::query()
            ->when($show === 'open', fn ($query) => $query->whereNull('reviewed_at'))
            ->with(['user:id,name,email,is_banned', 'attempt:id,problem_id,number,review_closed_at,review_warnings', 'attempt.problem:id,title'])
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ReviewModerationCase $case): array => $this->present($case));

        return Inertia::render('admin/moderation', [
            'cases' => $cases,
            'show' => $show,
            'openCount' => ReviewModerationCase::query()->whereNull('reviewed_at')->count(),
            'keepDays' => ReviewModerationCase::KEEP_DAYS,
        ]);
    }

    public function review(ReviewModerationCase $case): RedirectResponse
    {
        $case->update(['reviewed_at' => $case->reviewed_at ? null : now()]);

        return back()->with('success', $case->reviewed_at ? 'Ditandai sudah ditinjau.' : 'Ditandai belum ditinjau.');
    }

    public function reopen(ReviewModerationCase $case, ReviewModeration $moderation): RedirectResponse
    {
        abort_if($case->attempt?->review_closed_at === null, 422, 'Chat ini tidak sedang ditutup.');

        $moderation->reopen($case->attempt);
        $case->update(['reviewed_at' => $case->reviewed_at ?? now()]);

        return back()->with('success', 'Chat dibuka lagi; pengguna sudah diberi tahu.');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ReviewModerationCase $case): array
    {
        return [
            'id' => $case->id,
            'type' => $case->type->value,
            'reason' => $case->reason,
            'messages' => $case->messages,
            'reviewedAt' => $case->reviewed_at?->toIso8601String(),
            'createdAt' => $case->created_at->toIso8601String(),
            'user' => $case->user ? ['id' => $case->user->id, 'name' => $case->user->name, 'email' => $case->user->email, 'banned' => $case->user->is_banned] : null,
            'problemTitle' => $case->attempt?->problem?->title,
            'attemptNumber' => $case->attempt?->number,
            'chatClosed' => $case->attempt?->review_closed_at !== null,
            'chatWarnings' => (int) $case->attempt?->review_warnings,
        ];
    }
}
