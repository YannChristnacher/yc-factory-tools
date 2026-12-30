<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Spatie\Permission\Models\Role;

test('creates exactly the roles of the enum with the migrations', function () {
    expect(Role::query()->pluck('name')->all())->toEqualCanonicalizing(['user', 'admin'])
        ->and(array_column(UserRole::cases(), 'value'))->toEqualCanonicalizing(['user', 'admin']);
});

test('gives the user role by default to the users of the factory', function () {
    expect(User::factory()->create()->getRoleNames()->all())->toBe(['user']);
});

test('creates an admin with the factory', function () {
    expect(User::factory()->admin()->create()->getRoleNames()->all())->toBe(['admin']);
});
