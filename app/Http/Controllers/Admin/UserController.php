<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Account\DeleteAccountAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTesterRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\Admin\AdminStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The user list. Admins see numbers about a user and can edit their name,
 * email and verification, ban, delete, or switch tester mode. Never their
 * problems, code, chats or files. Admin accounts are managed with
 * `php artisan user:make-admin`, not here.
 */
class UserController extends Controller
{
    private const FILTERS = ['all', 'tester', 'banned', 'unverified', 'admin'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('q'));
        $filter = in_array($request->string('filter')->value(), self::FILTERS, true) ? $request->string('filter')->value() : 'all';

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($filter === 'tester', fn ($query) => $query->where('is_tester', true)->where(fn ($query) => $query->whereNull('tester_until')->orWhere('tester_until', '>', now())))
            ->when($filter === 'banned', fn ($query) => $query->where('is_banned', true))
            ->when($filter === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->when($filter === 'admin', fn ($query) => $query->where('role', UserRole::Admin))
            ->withCount(['problems', 'attempts'])
            ->withSum('attempts', 'review_warnings')
            ->withSum(['aiUsageLogs' => fn ($query) => $query->where('created_at', '>=', now()->subDays(30))], 'cost_usd')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => [
                ...$this->summary($user),
                'problems' => $user->problems_count,
                'attempts' => $user->attempts_count,
                'warnings' => (int) $user->attempts_sum_review_warnings,
                'cost30d' => round((float) $user->ai_usage_logs_sum_cost_usd, 4),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => ['q' => $search, 'filter' => $filter],
        ]);
    }

    public function show(User $user, AdminStats $stats): Response
    {
        return Inertia::render('admin/users/show', [
            'user' => $this->summary($user),
            'stats' => $stats->user($user),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $verified = $request->boolean('verified');

        $user->forceFill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'email_verified_at' => $verified ? ($user->email_verified_at ?? now()) : null,
        ])->save();

        return back()->with('success', 'Data pengguna disimpan.');
    }

    public function ban(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $banned = $request->boolean('banned');
        $user->forceFill(['is_banned' => $banned])->save();

        return back()->with('success', $banned ? "{$user->name} diblokir." : "Blokir {$user->name} dibuka.");
    }

    public function tester(UpdateTesterRequest $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);
        $enabled = $request->boolean('enabled');
        // Active through the whole chosen day.
        $until = $enabled && $request->filled('until') ? Carbon::parse($request->validated('until'))->endOfDay() : null;

        $user->forceFill(['is_tester' => $enabled, 'tester_until' => $until])->save();

        return back()->with('success', $enabled ? 'Mode penguji aktif.' : 'Mode penguji dimatikan.');
    }

    public function destroy(User $user, DeleteAccountAction $delete): RedirectResponse
    {
        $this->ensureManageable($user);
        $name = $user->name;
        $delete->handle($user);

        return to_route('admin.users.index')->with('success', "Akun {$name} dihapus.");
    }

    private function ensureManageable(User $user): void
    {
        abort_if($user->isAdmin(), 403, 'Akun admin diatur lewat command, bukan dari sini.');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatarUrl' => $user->avatar_url,
            'role' => $user->role->value,
            'verified' => $user->email_verified_at !== null,
            'banned' => $user->is_banned,
            'tester' => $user->isTester(),
            'testerUntil' => $user->isTester() ? $user->tester_until?->toIso8601String() : null,
            'joinedAt' => $user->created_at->toIso8601String(),
        ];
    }
}
