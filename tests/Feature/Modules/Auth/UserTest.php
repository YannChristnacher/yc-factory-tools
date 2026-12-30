<?php

use App\Modules\Auth\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;

test('stores the user with a hashed password', function () {
    $user = User::query()->create([
        'first_name' => 'Marie',
        'last_name' => 'Curie',
        'email' => 'marie@example.com',
        'password' => 'a-secret-password',
    ]);

    $this->assertDatabaseHas('users', [
        'first_name' => 'Marie',
        'last_name' => 'Curie',
        'email' => 'marie@example.com',
    ]);
    expect($user->getRawOriginal('password'))->not->toBe('a-secret-password')
        ->and(Hash::check('a-secret-password', $user->refresh()->password))->toBeTrue();
});

test('gives the full name', function () {
    $user = User::factory()->make(['first_name' => 'Marie', 'last_name' => 'Curie']);

    expect($user->full_name)->toBe('Marie Curie');
});

test('stores the email in lowercase', function () {
    User::factory()->create(['email' => 'Marie.Curie@Example.com']);

    $this->assertDatabaseHas('users', ['email' => 'marie.curie@example.com']);
});

test('refuses an email already used, whatever its case', function () {
    User::factory()->create(['email' => 'marie@example.com']);

    User::factory()->create(['email' => 'MARIE@example.com']);
})->throws(UniqueConstraintViolationException::class);
