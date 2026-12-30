<?php

use App\Modules\Auth\Models\User;
use Inertia\Testing\AssertableInertia;

test('sends only the full name of the user to the front', function () {
    $user = User::factory()->create(['first_name' => 'Marie', 'last_name' => 'Curie']);

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user', ['name' => 'Marie Curie']));
});

test('sends no user to the front for a guest', function () {
    $this->get(route('auth.login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user', null));
});
