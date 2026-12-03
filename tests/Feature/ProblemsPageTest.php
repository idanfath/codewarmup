<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('authenticated user can view the problems page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.problems.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/problems/index'));
});

test('guests are redirected from the problems page', function () {
    $this->get(route('app.problems.index'))->assertRedirect(route('login'));
});

test('the style guide page is only registered in local environment', function () {
    $this->actingAs(User::factory()->create())
        ->get('/app/ui')
        ->assertNotFound();
});
