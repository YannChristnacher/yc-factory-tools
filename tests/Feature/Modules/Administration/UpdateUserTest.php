<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
    $this->user = User::factory()->create([
        'first_name' => 'Marie', 'last_name' => 'Curie', 'email' => 'marie@example.com', 'password' => 'the-old-password',
    ]);
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $data
 */
function updateUser(array $data = [], ?User $user = null): TestResponse
{
    $user ??= test()->user;

    return test()->from(route('administration.users.edit', $user))->put(route('administration.users.update', $user), [
        'first_name' => 'Marie',
        'last_name' => 'Curie',
        'email' => 'marie@example.com',
        'role' => 'user',
        'password' => '',
        'password_confirmation' => '',
        ...$data,
    ]);
}

/**
 * Opens a session for the user, calls the action as the admin, then goes back to the session of the user.
 */
function visitHomeAfter(Closure $action, bool $remember): TestResponse
{
    $name = Auth::guard()->getRecallerName();
    Auth::logout();
    test()->flushSession();
    $login = test()->post(route('auth.login.store'), [
        'email' => 'marie@example.com', 'password' => 'the-old-password', 'remember' => $remember,
    ]);
    test()->get(route('home'))->assertOk();
    $session = session()->all();

    test()->flushSession();
    test()->actingAs(test()->admin);
    $action();

    Auth::forgetGuards();
    test()->flushSession();
    $remember
        ? test()->withCookie($name, $login->getCookie($name)->getValue())
        : test()->withSession($session);

    return test()->get(route('home'));
}

test('displays the current values, without any password', function () {
    $this->get("/administration/users/{$this->user->id}/edit")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/administration/Pages/Users/Edit')
            ->where('page.title', 'Modifier Marie Curie')
            ->where('page.breadcrumbs.3', ['label' => 'Modifier Marie Curie'])
            ->has('roles', 2)
            ->where('user', [
                'id' => $this->user->id,
                'first_name' => 'Marie',
                'last_name' => 'Curie',
                'email' => 'marie@example.com',
                'role' => 'user',
            ]));
});

test('changes the account and its role', function () {
    updateUser(['first_name' => 'Irène', 'last_name' => 'Joliot', 'email' => 'Irene@Example.com', 'role' => 'admin'])
        ->assertRedirect(route('administration.users.index'));

    $this->user = User::query()->findOrFail($this->user->id);
    expect($this->user->full_name)->toBe('Irène Joliot')
        ->and($this->user->email)->toBe('irene@example.com')
        ->and($this->user->getRoleNames()->all())->toBe([UserRole::Admin->value]);
    $this->get(route('administration.users.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->hasFlash('alert', ['color' => 'success', 'text' => 'L’utilisateur Irène Joliot a été modifié.']));
});

test('refuses invalid values, and changes nothing', function (array $data, string $field, string $message) {
    updateUser(['first_name' => 'Irène', 'role' => 'admin', 'password' => 'the-new-password', 'password_confirmation' => 'the-new-password', ...$data])
        ->assertRedirect(route('administration.users.edit', $this->user))
        ->assertSessionHasErrors([$field => $message]);

    $user = User::query()->findOrFail($this->user->id);
    expect($user->getAttributes())->toEqual($this->user->refresh()->getAttributes())
        ->and($user->full_name)->toBe('Marie Curie')
        ->and($user->getRoleNames()->all())->toBe(['user'])
        ->and(Hash::check('the-old-password', $user->password))->toBeTrue();
})->with([
    'no last name' => [['last_name' => ''], 'last_name', 'Le champ nom est obligatoire.'],
    'invalid email' => [['email' => 'marie'], 'email', 'Le champ adresse email doit être une adresse email valide.'],
    'used email' => [['email' => 'Admin@Example.com'], 'email', 'La valeur du champ adresse email est déjà utilisée.'],
    'unknown role' => [['role' => 'owner'], 'role', 'La valeur du champ rôle est invalide.'],
    'other confirmation' => [['password_confirmation' => 'other'], 'password', 'La confirmation du champ mot de passe ne correspond pas.'],
]);

test('does not ignore a confirmation without password', function () {
    updateUser(['password_confirmation' => 'the-new-password'])->assertSessionHasErrors('password');
});

test('keeps the password when the field is empty', function (bool $remember) {
    visitHomeAfter(fn () => updateUser(['first_name' => 'Irène'])->assertSessionHasNoErrors(), $remember)->assertOk();

    expect($this->user->refresh()->first_name)->toBe('Irène')
        ->and(Hash::check('the-old-password', $this->user->password))->toBeTrue();
})->with(['open session' => false, 'remembered' => true]);

test('logs the user out everywhere when the password changes', function (bool $remember) {
    $data = ['password' => 'the-new-password', 'password_confirmation' => 'the-new-password'];

    visitHomeAfter(fn () => updateUser($data)->assertSessionHasNoErrors(), $remember)
        ->assertRedirect(route('auth.login'));

    expect(Hash::check('the-new-password', $this->user->refresh()->password))->toBeTrue();
})->with(['open session' => false, 'remembered' => true]);

test('disables a pending password link when the password changes', function () {
    $token = Password::createToken($this->user);

    updateUser(['password' => 'the-new-password', 'password_confirmation' => 'the-new-password']);

    expect(Password::tokenExists($this->user->refresh(), $token))->toBeFalse();
});

test('forbids admins to change their own account here', function () {
    $this->get(route('administration.users.edit', $this->admin))->assertForbidden();
    updateUser(['role' => 'user'], $this->admin)->assertForbidden();

    expect($this->admin->fresh()->getRoleNames()->all())->toBe(['admin'])
        ->and($this->admin->fresh()->email)->toBe('admin@example.com');
});

test('is reserved to admins', function (bool $loggedIn) {
    $loggedIn ? $this->actingAs(User::factory()->create()) : Auth::logout();
    $expect = fn (TestResponse $response) => $loggedIn
        ? $response->assertForbidden()
        : $response->assertRedirect(route('auth.login'));

    $expect($this->get(route('administration.users.edit', $this->user)));
    $expect(updateUser(['first_name' => 'Irène']));
    // An unknown account must give the same answer.
    $expect($this->get('/administration/users/999999/edit'));

    expect($this->user->refresh()->first_name)->toBe('Marie');
})->with(['guest' => false, 'user' => true]);
