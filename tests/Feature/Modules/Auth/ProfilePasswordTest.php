<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'marie@example.com', 'password' => 'the-old-password']);
});

function loginWithOldPassword(bool $remember = false): TestResponse
{
    test()->flushSession();
    Auth::forgetGuards();

    return test()->post(route('auth.login.store'), [
        'email' => 'marie@example.com', 'password' => 'the-old-password', 'remember' => $remember,
    ]);
}

/**
 * @param  array<string, mixed>  $data
 */
function changePassword(array $data = []): TestResponse
{
    return test()->put(route('auth.profile.password.update'), [
        'password' => 'the-new-password',
        'password_confirmation' => 'the-new-password',
        ...$data,
    ]);
}

function currentPasswordIs(string $password): bool
{
    return Hash::check($password, test()->user->refresh()->password);
}

test('changes the password and stays logged in', function () {
    loginWithOldPassword();
    $this->get(route('auth.profile.edit'))->assertOk();

    changePassword()->assertRedirect(route('auth.profile.edit'));

    expect(currentPasswordIs('the-new-password'))->toBeTrue();
    // A new request reads the user again, and compares its password with the session.
    Auth::forgetGuards();
    $this->get(route('auth.profile.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->hasFlash('alert', ['color' => 'success', 'text' => 'Votre mot de passe a été modifié.']));
});

test('refuses an invalid password', function (array $data, string $message) {
    loginWithOldPassword();

    changePassword($data)->assertSessionHasErrors(['password' => $message]);

    expect(currentPasswordIs('the-old-password'))->toBeTrue();
})->with([
    'empty' => [['password' => '', 'password_confirmation' => ''], 'Le champ mot de passe est obligatoire.'],
    'weak' => [['password' => 'abc', 'password_confirmation' => 'abc'], 'Le champ mot de passe doit contenir au moins 8 caractères.'],
    'not confirmed' => [['password_confirmation' => 'another-password'], 'La confirmation du champ mot de passe ne correspond pas.'],
    'no confirmation' => [['password_confirmation' => ''], 'La confirmation du champ mot de passe ne correspond pas.'],
]);

test('logs out the other devices', function (bool $remember) {
    $name = Auth::guard()->getRecallerName();
    $login = loginWithOldPassword($remember);
    $this->get(route('home'))->assertOk();
    $session = session()->all();

    loginWithOldPassword();
    changePassword()->assertRedirect(route('auth.profile.edit'));

    // Back to the first device: its session, or only its cookie when the session has expired.
    Auth::forgetGuards();
    $this->flushSession();
    $remember
        ? $this->withCookie($name, $login->getCookie($name)->getValue())
        : $this->withSession($session);

    $this->get(route('home'))->assertRedirect(route('auth.login'));
})->with(['open session' => false, 'remembered' => true]);

test('sends a guest to the login', function () {
    changePassword()->assertRedirect(route('auth.login'));

    expect(currentPasswordIs('the-old-password'))->toBeTrue();
});

test('ignores any other data', function () {
    $other = User::factory()->create(['password' => 'the-old-password']);
    loginWithOldPassword();

    changePassword(['id' => $other->id, 'user_id' => $other->id, 'email' => $other->email, 'role' => 'admin'])
        ->assertSessionHasNoErrors();

    $user = User::query()->findOrFail($this->user->id);
    expect(Hash::check('the-old-password', $other->refresh()->password))->toBeTrue()
        ->and(Hash::check('the-new-password', $user->password))->toBeTrue()
        ->and($user->email)->toBe('marie@example.com')
        ->and($user->hasRole(UserRole::Admin))->toBeFalse();
});

test('disables a pending password link', function () {
    $token = Password::createToken($this->user);
    loginWithOldPassword();

    changePassword()->assertSessionHasNoErrors();

    expect(Password::tokenExists($this->user->refresh(), $token))->toBeFalse();
});
