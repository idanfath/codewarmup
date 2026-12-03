<?php

use Inertia\Testing\AssertableInertia as Assert;

test('legal pages are public', function (string $route, string $component) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['legal.privacy', 'legal/privacyPolicy'],
    ['legal.terms', 'legal/termsOfService'],
]);
