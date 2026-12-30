<?php

use App\Modules\Auth\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('displays the home page with its title', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/core/Pages/Welcome')
            ->where('page', [
                'title' => 'Accueil',
                'subtitle' => null,
                'breadcrumbs' => [['label' => 'Accueil']],
            ]));
});
