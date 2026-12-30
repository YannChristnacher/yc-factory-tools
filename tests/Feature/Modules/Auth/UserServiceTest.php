<?php

use App\Modules\Auth\Dtos\CreateUserDto;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;

function createUser(string $email = 'marie@example.com', UserRole $role = UserRole::User): User
{
    return app(UserService::class)->create(new CreateUserDto(
        firstName: 'Marie',
        lastName: 'Curie',
        email: $email,
        password: 'a-secret-password',
        role: $role,
    ));
}

test('creates a user with the user role by default', function () {
    $user = app(UserService::class)->create(new CreateUserDto(
        firstName: 'Marie',
        lastName: 'Curie',
        email: 'marie@example.com',
        password: 'a-secret-password',
    ))->refresh();

    expect($user->full_name)->toBe('Marie Curie')
        ->and($user->email)->toBe('marie@example.com')
        ->and(Hash::check('a-secret-password', $user->password))->toBeTrue()
        ->and($user->getRoleNames()->all())->toBe(['user']);
});

test('creates an admin with the admin role only', function () {
    expect(createUser(role: UserRole::Admin)->refresh()->getRoleNames()->all())->toBe(['admin']);
});

test('replaces the role of a user', function (UserRole $from, UserRole $to) {
    $user = createUser(role: $from);

    app(UserService::class)->changeRole($user, $to);

    expect($user->refresh()->getRoleNames()->all())->toBe([$to->value]);
})->with([
    'promotion' => [UserRole::User, UserRole::Admin],
    'demotion' => [UserRole::Admin, UserRole::User],
    'same role' => [UserRole::User, UserRole::User],
]);

test('refuses an email already used, whatever its case', function () {
    createUser('marie@example.com');

    expect(fn () => createUser('MARIE@example.com'))
        ->toThrow(ValidationException::class, 'La valeur du champ adresse email est déjà utilisée.')
        ->and(User::query()->count())->toBe(1);
});

test('keeps no user when the role cannot be given', function () {
    Role::findByName('admin')->delete();

    expect(fn () => createUser(role: UserRole::Admin))->toThrow(RoleDoesNotExist::class)
        ->and(User::query()->count())->toBe(0);
});
