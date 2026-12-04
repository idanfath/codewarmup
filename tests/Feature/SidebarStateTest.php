<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('the sidebar opens by default, and focus screens start collapsed', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.problems.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sidebarOpen', true)
            ->where('focusSidebarOpen', false));
});

test('the saved sidebar states come back from their cookies', function () {
    // The browser writes these cookies unencrypted, so the server must read them as-is.
    $this->actingAs(User::factory()->create())
        ->withUnencryptedCookies(['sidebar_state' => 'false', 'sidebar_state_focus' => 'true'])
        ->get(route('app.problems.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sidebarOpen', false)
            ->where('focusSidebarOpen', true));
});
