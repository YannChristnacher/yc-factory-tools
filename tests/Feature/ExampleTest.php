<?php

use App\Modules\Auth\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});
