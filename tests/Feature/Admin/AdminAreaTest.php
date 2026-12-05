<?php

use App\Actions\Account\DeleteAccountAction;
use App\Enums\AiFeature;
use App\Enums\ModerationCaseType;
use App\Models\AiUsageLog;
use App\Models\Attempt;
use App\Models\Notification;
use App\Models\ReviewModerationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Http::fake(['*/api/v2/runtimes' => Http::response([['language' => 'python', 'version' => '3.12.0']])]);
    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.test']);
});

test('the admin area is a 404 for anyone but admins', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
    $this->actingAs($this->user)->get(route($route))->assertNotFound();
    $this->actingAs($this->admin)->get(route($route))->assertOk();
})->with(['admin.dashboard', 'admin.usage', 'admin.users.index', 'admin.notifications.index', 'admin.system', 'admin.moderation.index']);

test('admins are sent from the practice pages to the admin area but keep settings and notifications', function () {
    $this->actingAs($this->admin)->get(route('app.dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($this->admin)->get(route('app.problems.index'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($this->admin)->get(route('app.settings'))->assertOk();
    $this->actingAs($this->admin)->get(route('app.notifications'))->assertOk();
    $this->actingAs($this->user)->get(route('app.dashboard'))->assertOk();
});

test('the dashboard and usage page add up the usage log', function () {
    AiUsageLog::factory()->for($this->user)->create(['feature' => AiFeature::Generate, 'model' => 'gemini-4-hydrogen', 'cost_usd' => 0.05]);
    AiUsageLog::factory()->for($this->user)->create(['cost_usd' => 0.01, 'tester' => true]);
    AiUsageLog::factory()->for($this->user)->create(['cost_usd' => 1, 'created_at' => now()->subDays(40)]);

    $this->actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('cost.today', 0.06)
            ->where('users.total', 1)
            ->has('cost.daily', 14));

    $this->actingAs($this->admin)->get(route('admin.usage', ['days' => 30]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('usage.totals.cost', 0.06)
            ->where('usage.totals.testerCost', 0.01)
            ->where('usage.byFeature.0.feature', 'generate')
            ->where('usage.topUsers.0.email', 'budi@example.test'));
});

test('an admin edits a user\'s name, email and verification', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $this->user), ['name' => 'Budi S', 'email' => 'budi.s@example.test', 'verified' => false])
        ->assertSessionHasNoErrors();

    expect($this->user->fresh())
        ->name->toBe('Budi S')
        ->email->toBe('budi.s@example.test')
        ->email_verified_at->toBeNull();

    $this->actingAs($this->admin)->put(route('admin.users.update', $this->user), ['name' => 'Budi S', 'email' => 'budi.s@example.test', 'verified' => true]);

    expect($this->user->fresh()->email_verified_at)->not->toBeNull();
});

test('an admin bans, switches tester mode and deletes users, never other admins', function () {
    $this->actingAs($this->admin)->put(route('admin.users.ban', $this->user), ['banned' => true]);
    expect($this->user->fresh()->is_banned)->toBeTrue();

    $this->actingAs($this->admin)->put(route('admin.users.tester', $this->user), ['enabled' => true, 'until' => now()->addDays(3)->toDateString()])->assertSessionHasNoErrors();
    expect($this->user->fresh())->isTester()->toBeTrue()
        ->and($this->user->fresh()->tester_until->toDateTimeString())->toBe(now()->addDays(3)->endOfDay()->toDateTimeString());

    $this->actingAs($this->admin)->put(route('admin.users.tester', $this->user), ['enabled' => true, 'until' => now()->subDay()->toDateString()])
        ->assertSessionHasErrors(['until' => 'Tanggal berakhir tidak boleh sebelum hari ini.']);

    $other = User::factory()->admin()->create();
    $this->actingAs($this->admin)->put(route('admin.users.ban', $other), ['banned' => true])->assertForbidden();
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $other))->assertForbidden();

    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->user))->assertRedirect(route('admin.users.index'));
    expect(User::find($this->user->id))->toBeNull();
});

test('the user list filters and searches', function () {
    User::factory()->create(['name' => 'Sari', 'is_tester' => true]);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['filter' => 'tester']))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Sari'));

    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'budi']))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.email', 'budi@example.test'));
});

test('a tester has no daily generate quota until tester mode ends', function () {
    config(['ai.generation.daily_limit' => 0]);
    $this->user->update(['is_tester' => true]);

    $this->actingAs($this->user)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.generationQuota.unlimited', true)->where('auth.user.tester_active', true));
});

test('an admin sends a notification to every user or to some by email', function () {
    $this->actingAs($this->admin)->post(route('admin.notifications.store'), [
        'title' => 'Pemeliharaan', 'body' => 'Server dirawat malam ini.', 'target' => 'everyone',
    ])->assertSessionHasNoErrors();

    $notification = Notification::query()->latest('id')->first();
    expect($notification->recipients()->pluck('user_id')->all())->toBe([$this->user->id]);

    $this->actingAs($this->admin)->post(route('admin.notifications.store'), [
        'title' => 'Halo', 'body' => 'Hai.', 'target' => 'users', 'emails' => "budi@example.test\nnobody@example.test",
    ])->assertSessionHasErrors(['emails' => 'Tidak ada akun dengan email: nobody@example.test']);

    $this->actingAs($this->admin)->post(route('admin.notifications.store'), [
        'title' => 'Halo', 'body' => 'Hai.', 'target' => 'users', 'emails' => 'BUDI@example.test', 'action_url' => '/app', 'action_label' => 'Buka',
    ])->assertSessionHasNoErrors();
});

test('an admin reviews a moderation case and reopens a closed chat', function () {
    $attempt = Attempt::factory()->gaveUp()->create(['review_closed_at' => now(), 'review_closed_reason' => 'Jailbreak.', 'review_warnings' => 2]);
    $case = ReviewModerationCase::factory()->for($attempt)->create(['type' => ModerationCaseType::Closed, 'user_id' => $attempt->user_id]);

    $this->actingAs($this->admin)->get(route('admin.moderation.index'))
        ->assertInertia(fn (Assert $page) => $page->has('cases.data', 1)->where('cases.data.0.chatClosed', true));

    $this->actingAs($this->admin)->post(route('admin.moderation.reopen', $case))->assertSessionHasNoErrors();

    expect($attempt->fresh())
        ->review_closed_at->toBeNull()
        ->review_warnings->toBe(0)
        ->and($case->fresh()->reviewed_at)->not->toBeNull()
        ->and(Notification::query()->where('title', 'Chat review dibuka lagi')->exists())->toBeTrue();

    $this->actingAs($this->admin)->get(route('admin.moderation.index'))
        ->assertInertia(fn (Assert $page) => $page->has('cases.data', 0));
});

test('a moderation copy outlives its problem but not the account', function () {
    $case = ReviewModerationCase::factory()->create();

    $case->attempt->problem->delete();
    expect($case->fresh())->not->toBeNull()->attempt_id->toBeNull();

    $this->actingAs($this->admin)->get(route('admin.moderation.index'))
        ->assertInertia(fn (Assert $page) => $page->where('cases.data.0.problemTitle', null)->where('cases.data.0.chatClosed', false));

    app(DeleteAccountAction::class)->handle($case->user);
    expect(ReviewModerationCase::count())->toBe(0);
});

test('moderation copies are deleted after 90 days', function () {
    ReviewModerationCase::factory()->create(['created_at' => now()->subDays(91), 'reviewed_at' => null]);
    $kept = ReviewModerationCase::factory()->create(['created_at' => now()->subDays(80)]);

    $this->artisan('model:prune', ['--model' => [ReviewModerationCase::class]])->assertSuccessful();

    expect(ReviewModerationCase::pluck('id')->all())->toBe([$kept->id]);
});

test('make-admin promotes an existing account and marks it verified', function () {
    $user = User::factory()->unverified()->create();

    $this->artisan('user:make-admin', ['email' => $user->email])->assertSuccessful();

    expect($user->fresh())->isAdmin()->toBeTrue()->email_verified_at->not->toBeNull();

    $this->artisan('user:make-admin', ['email' => 'nobody@example.test'])->assertFailed();
});
