<?php

use App\Enums\ProgrammingLanguage;
use App\Enums\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('guests get the system appearance', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('appearance', 'system'));
});

test('a new user defaults to the system theme', function () {
    $user = User::factory()->create();

    expect($user->fresh()->theme)->toBe(Theme::System);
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

    expect($user->fresh()->theme)->toBe(Theme::System);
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
