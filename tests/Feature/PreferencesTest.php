<?php

use App\Enums\ProgrammingLanguage;
use App\Enums\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('guests get the light appearance', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('appearance', 'light'));
});

test('guests get no follow-the-system script in the page shell', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('prefers-color-scheme: dark', false);
});

test('a new user defaults to the light theme', function () {
    $user = User::factory()->create();

    expect($user->fresh()->theme)->toBe(Theme::Light);
});

test('a user can update their theme', function (string $theme) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('app.dashboard'))
        ->patch(route('app.preferences.update'), ['theme' => $theme])
        ->assertRedirect(route('app.dashboard'));

    expect($user->fresh()->theme->value)->toBe($theme);
})->with(Theme::values());

test('an invalid theme is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('app.preferences.update'), ['theme' => 'neon'])
        ->assertSessionHasErrors('theme');

    expect($user->fresh()->theme)->toBe(Theme::Light);
});

test('guests cannot update the theme', function () {
    $this->patch(route('app.preferences.update'), ['theme' => 'dark'])
        ->assertRedirect(route('login'));
});

test('the shared appearance prop reflects the saved theme', function () {
    $user = User::factory()->create(['theme' => Theme::Dark]);

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('appearance', 'dark'));
});

test('the dark class is rendered on first paint for dark users', function () {
    $user = User::factory()->create(['theme' => Theme::Dark]);

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertOk()
        ->assertSee('<html lang="en" class="dark">', false);
});

test('a user can update their default language', function (string $language) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('app.settings'))
        ->patch(route('app.preferences.update'), ['default_language' => $language])
        ->assertRedirect(route('app.settings'));

    expect($user->fresh()->default_language->value)->toBe($language);
})->with(ProgrammingLanguage::values());

test('a new user defaults to python', function () {
    expect(User::factory()->create()->fresh()->default_language)->toBe(ProgrammingLanguage::Python);
});

test('an invalid language is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('app.preferences.update'), ['default_language' => 'cobol'])
        ->assertSessionHasErrors('default_language');
});

test('at least one preference is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('app.preferences.update'), [])
        ->assertSessionHasErrors(['theme', 'default_language']);
});

test('the default language is shared', function () {
    $user = User::factory()->create(['default_language' => ProgrammingLanguage::Go]);

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('default_language', 'go'));
});

test('the browser time zone is saved without a page reload', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patchJson(route('app.preferences.update'), ['timezone' => 'Asia/Makassar'])
        ->assertNoContent();

    expect($user->fresh()->timezone)->toBe('Asia/Makassar');
});

test('an unknown time zone is rejected', function () {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $this->actingAs($user)
        ->patchJson(route('app.preferences.update'), ['timezone' => 'Mars/Olympus'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('timezone');

    expect($user->fresh()->timezone)->toBe('Asia/Jakarta');
});

test('saving one preference leaves the others alone', function () {
    $user = User::factory()->create(['theme' => Theme::Dark, 'timezone' => 'Asia/Jayapura']);

    $this->actingAs($user)
        ->patch(route('app.preferences.update'), ['default_language' => 'go'])
        ->assertRedirect();

    $user->refresh();
    expect($user->theme)->toBe(Theme::Dark)
        ->and($user->timezone)->toBe('Asia/Jayapura')
        ->and($user->default_language)->toBe(ProgrammingLanguage::Go);
});
