<?php

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'marie@example.com', 'password' => 'the-old-password']);
    $this->token = Password::createToken($this->user);
});

/**
 * @param  array<string, mixed>  $data
 */
function resetPassword(array $data = []): TestResponse
{
    return test()->post(route('auth.password.update'), [
        'token' => test()->token,
        'email' => 'marie@example.com',
        'password' => 'the-new-password',
        'password_confirmation' => 'the-new-password',
        ...$data,
    ]);
}

function passwordIs(string $password): bool
{
    return Hash::check($password, test()->user->refresh()->password);
}

test('displays the page of the link', function () {
    $this->get("/auth/reset-password/{$this->token}?email=marie%40example.com")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/auth/Pages/ResetPassword')
            ->where('page.title', 'Nouveau mot de passe')
            ->where('token', $this->token)
            ->where('email', 'marie@example.com'));
});

test('changes the password, then goes to the login', function (string $email) {
    resetPassword(['email' => $email])->assertRedirect(route('auth.login'));

    expect(passwordIs('the-new-password'))->toBeTrue();
    $this->assertGuest();
    $this->get(route('auth.login'))->assertInertia(fn (AssertableInertia $page) => $page
        ->hasFlash('alert', ['color' => 'success', 'text' => 'Votre mot de passe a été modifié. Vous pouvez vous connecter.']));
})->with(['marie@example.com', 'Marie@Example.com']);

test('refuses an expired link', function () {
    $this->travel(61)->minutes();

    resetPassword()->assertSessionHasErrors(['email' => 'Ce lien n’est plus valable. Veuillez en demander un nouveau.']);

    expect(passwordIs('the-old-password'))->toBeTrue();
});

test('accepts a link until it expires', function () {
    $this->travel(59)->minutes();

    resetPassword()->assertRedirect(route('auth.login'));

    expect(passwordIs('the-new-password'))->toBeTrue();
});

test('refuses a link already used', function () {
    resetPassword();

    resetPassword(['password' => 'another-password', 'password_confirmation' => 'another-password'])
        ->assertSessionHasErrors('email');

    expect(passwordIs('the-new-password'))->toBeTrue();
});

test('gives the same error for a forged link and an unknown email', function (array $data) {
    resetPassword($data)
        ->assertSessionHasErrors(['email' => 'Ce lien n’est plus valable. Veuillez en demander un nouveau.']);

    expect(passwordIs('the-old-password'))->toBeTrue();
})->with([
    'forged token' => [['token' => 'forged']],
    'unknown email' => [['email' => 'unknown@example.com']],
]);

test('keeps the link usable after an invalid password', function (array $data, string $message) {
    resetPassword($data)->assertSessionHasErrors(['password' => $message]);
    expect(passwordIs('the-old-password'))->toBeTrue();

    resetPassword()->assertRedirect(route('auth.login'));
    expect(passwordIs('the-new-password'))->toBeTrue();
})->with([
    'weak' => [['password' => 'abc', 'password_confirmation' => 'abc'], 'Le champ mot de passe doit contenir au moins 8 caractères.'],
    'not confirmed' => [['password_confirmation' => 'another-password'], 'La confirmation du champ mot de passe ne correspond pas.'],
]);

test('logs out the other devices', function (bool $remember) {
    $name = Auth::guard()->getRecallerName();
    $login = $this->post(route('auth.login.store'), [
        'email' => 'marie@example.com', 'password' => 'the-old-password', 'remember' => $remember,
    ]);
    $this->get(route('home'))->assertOk();
    $session = session()->all();

    // Another browser, without the session.
    $this->flushSession();
    Auth::forgetGuards();
    resetPassword()->assertRedirect(route('auth.login'));

    // Back to the first device: its session, or only its cookie when the session has expired.
    Auth::forgetGuards();
    $remember
        ? $this->flushSession()->withCookie($name, $login->getCookie($name)->getValue())
        : $this->withSession($session);

    $this->get(route('home'))->assertRedirect(route('auth.login'));
})->with(['open session' => false, 'remembered' => true]);
