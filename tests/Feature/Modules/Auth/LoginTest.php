<?php

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'marie@example.com', 'password' => 'a-secret-password']);
});

/**
 * @param  array<string, mixed>  $data
 */
function logIn(array $data = []): TestResponse
{
    return test()->from(route('auth.login'))->post(route('auth.login.store'), [
        'email' => 'marie@example.com',
        'password' => 'a-secret-password',
        'remember' => false,
        ...$data,
    ]);
}

/**
 * Same browser, after the end of the session.
 */
function expireSession(): void
{
    test()->flushSession();
    Auth::forgetGuards();
}

test('displays the login page to a guest', function () {
    $this->get('/auth/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/auth/Pages/Login')
            ->where('page.title', 'Connexion'));
});

test('logs in with valid credentials', function (string $email) {
    $this->get(route('auth.login'));
    $sessionId = session()->getId();

    logIn(['email' => $email])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($this->user);
    expect(session()->getId())->not->toBe($sessionId);
})->with(['same case' => 'marie@example.com', 'other case' => 'Marie@Example.com']);

test('gives the same error for an unknown email and a wrong password', function (array $data) {
    logIn($data)
        ->assertRedirect(route('auth.login'))
        ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte.']);

    $this->assertGuest();
})->with([
    'unknown email' => [['email' => 'unknown@example.com']],
    'wrong password' => [['password' => 'wrong-password']],
]);

test('explains invalid fields', function (array $data, string $field, string $message) {
    logIn($data)->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
})->with([
    'no email' => [['email' => ''], 'email', 'Le champ adresse email est obligatoire.'],
    'invalid email' => [['email' => 'marie'], 'email', 'Le champ adresse email doit être une adresse email valide.'],
    'no password' => [['password' => ''], 'password', 'Le champ mot de passe est obligatoire.'],
]);

test('blocks the login after five failures, for one minute', function () {
    $this->freezeTime();
    foreach (range(1, 5) as $attempt) {
        logIn(['password' => 'wrong-password']);
    }

    // The case of the email must not give more attempts.
    logIn(['email' => 'MARIE@example.com'])
        ->assertSessionHasErrors(['email' => 'Trop de tentatives de connexion. Veuillez réessayer dans 60 secondes.']);
    $this->assertGuest();

    $this->travel(61)->seconds();
    logIn()->assertRedirect(route('home'));
    $this->assertAuthenticated();
});

test('does not block another email or another address', function (array $data, string $ip) {
    User::factory()->create(['email' => 'pierre@example.com', 'password' => 'a-secret-password']);
    foreach (range(1, 5) as $attempt) {
        logIn(['password' => 'wrong-password']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    logIn($data)->assertRedirect(route('home'));

    $this->assertAuthenticated();
})->with([
    'another email' => [['email' => 'pierre@example.com'], '127.0.0.1'],
    'another address' => [[], '10.0.0.1'],
]);

test('forgets the failures after a login', function () {
    foreach (range(1, 4) as $attempt) {
        logIn(['password' => 'wrong-password']);
    }
    logIn();
    Auth::logout();
    logIn(['password' => 'wrong-password']);

    logIn()->assertRedirect(route('home'));

    $this->assertAuthenticated();
});

test('remembers the user for 30 days when asked', function () {
    $this->freezeTime();
    $name = Auth::guard()->getRecallerName();

    $cookie = logIn(['remember' => true])->getCookie($name);

    expect($cookie?->getExpiresTime())->toBe(now()->addDays(30)->getTimestamp());

    expireSession();
    $this->withCookie($name, $cookie->getValue())->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.name', $this->user->full_name));
});

test('forgets the user with the session when not asked', function () {
    logIn()->assertCookieMissing(Auth::guard()->getRecallerName());

    expireSession();
    $this->get(route('auth.login'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user', null));
});

test('sends a logged-in user back to the home page', function () {
    $this->actingAs($this->user);

    $this->get(route('auth.login'))->assertRedirect(route('home'));
    logIn()->assertRedirect(route('home'));
});

test('no longer has the example page', function () {
    $this->get('/auth/example')->assertNotFound();
});
