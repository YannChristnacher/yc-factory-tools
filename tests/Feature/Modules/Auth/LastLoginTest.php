<?php

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->freezeSecond();
    $this->user = User::factory()->create(['email' => 'marie@example.com', 'password' => 'a-secret-password']);
});

function submitLogin(string $password = 'a-secret-password', bool $remember = false): TestResponse
{
    return test()->post(route('auth.login.store'), [
        'email' => 'marie@example.com', 'password' => $password, 'remember' => $remember,
    ]);
}

test('has no last login before the first one', function () {
    expect($this->user->refresh()->last_login_at)->toBeNull();
});

test('records a login, without changing the update date', function () {
    $updatedAt = $this->user->updated_at;
    $this->travel(1)->hours();

    submitLogin()->assertRedirect(route('home'));

    $this->user->refresh();
    expect($this->user->last_login_at)->toEqual(now())
        ->and($this->user->updated_at)->toEqual($updatedAt);
});

test('records the return of a remembered user, not each page', function () {
    $name = Auth::guard()->getRecallerName();
    $cookie = submitLogin(remember: true)->getCookie($name)->getValue();
    $this->travel(3)->days();
    $this->flushSession();
    Auth::forgetGuards();

    $this->withCookie($name, $cookie)->get(route('home'))->assertOk();
    $returnedAt = now();
    expect($this->user->refresh()->last_login_at)->toEqual($returnedAt);

    $this->travel(10)->minutes();
    Auth::forgetGuards();
    $this->get(route('home'))->assertOk();
    expect($this->user->refresh()->last_login_at)->toEqual($returnedAt);
});

test('ignores a failed login', function () {
    submitLogin('wrong-password')->assertSessionHasErrors('email');

    expect($this->user->refresh()->last_login_at)->toBeNull();
});
