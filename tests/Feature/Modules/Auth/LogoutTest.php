<?php

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    User::factory()->create(['email' => 'marie@example.com', 'password' => 'a-secret-password']);
});

function loginOnNewDevice(bool $remember = false): TestResponse
{
    test()->flushSession();
    Auth::forgetGuards();

    return test()->post(route('auth.login.store'), [
        'email' => 'marie@example.com', 'password' => 'a-secret-password', 'remember' => $remember,
    ]);
}

test('logs out, then goes to the login', function () {
    loginOnNewDevice();
    $this->get(route('home'))->assertOk();
    $this->withSession(['secret' => 'value']);
    $sessionId = session()->getId();

    $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));

    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionId)
        ->and(session()->has('secret'))->toBeFalse();
    $this->get(route('home'))->assertRedirect(route('auth.login'));
});

test('forgets the remembered device', function () {
    $name = Auth::guard()->getRecallerName();
    $cookie = loginOnNewDevice(remember: true)->getCookie($name)->getValue();

    $this->withCookie($name, $cookie)->post(route('auth.logout'))->assertCookieExpired($name);
});

test('keeps the other devices logged in', function (bool $remember) {
    $name = Auth::guard()->getRecallerName();
    $login = loginOnNewDevice($remember);
    $this->get(route('home'))->assertOk();
    $session = session()->all();

    loginOnNewDevice($remember);
    $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));

    // Back to the first device: its session, or only its cookie when the session has expired.
    Auth::forgetGuards();
    $this->flushSession();
    $remember
        ? $this->withCookie($name, $login->getCookie($name)->getValue())
        : $this->withSession($session);

    $this->get(route('home'))->assertOk();
})->with(['open session' => false, 'remembered' => true]);

test('sends a guest to the login', function () {
    $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));
});
