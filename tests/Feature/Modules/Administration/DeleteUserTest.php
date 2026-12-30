<?php

use App\Modules\_Example\Models\Task;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->create([
        'first_name' => 'Marie', 'last_name' => 'Curie', 'email' => 'marie@example.com', 'password' => 'a-secret-password',
    ]);
    $this->actingAs($this->admin);
});

test('deletes a user with their data, then goes back to the same list', function () {
    $task = Task::factory()->create(['user_id' => $this->user->id]);
    $list = route('administration.users.index', ['search' => 'marie', 'sort' => 'name', 'page' => 2]);

    $this->from($list)->delete(route('administration.users.destroy', $this->user))->assertRedirect($list);

    $this->assertModelMissing($this->user);
    $this->assertModelMissing($task);
    $this->assertDatabaseMissing('model_has_roles', ['model_id' => $this->user->id]);
    $this->get($list)->assertInertia(fn (AssertableInertia $page) => $page
        ->hasFlash('alert', ['color' => 'success', 'text' => 'L’utilisateur Marie Curie a été supprimé.']));
});

test('logs the deleted user out', function (bool $remember) {
    $name = Auth::guard()->getRecallerName();
    Auth::logout();
    $login = $this->post(route('auth.login.store'), [
        'email' => 'marie@example.com', 'password' => 'a-secret-password', 'remember' => $remember,
    ]);
    $this->get(route('home'))->assertOk();
    $session = session()->all();

    $this->flushSession();
    $this->actingAs($this->admin)->delete(route('administration.users.destroy', $this->user));

    Auth::forgetGuards();
    $this->flushSession();
    $remember
        ? $this->withCookie($name, $login->getCookie($name)->getValue())
        : $this->withSession($session);

    $this->get(route('home'))->assertRedirect(route('auth.login'));
})->with(['open session' => false, 'remembered' => true]);

test('frees the email, without giving the old password link to the next account', function () {
    $token = Password::createToken($this->user);

    $this->delete(route('administration.users.destroy', $this->user));
    $next = User::factory()->create(['email' => 'marie@example.com']);

    expect(Password::tokenExists($next, $token))->toBeFalse();
});

test('forbids admins to delete their own account', function () {
    $this->delete(route('administration.users.destroy', $this->admin))->assertForbidden();

    $this->assertModelExists($this->admin);
});

test('is reserved to admins', function (bool $loggedIn) {
    $loggedIn ? $this->actingAs(User::factory()->create()) : Auth::logout();
    $expect = fn (TestResponse $response) => $loggedIn
        ? $response->assertForbidden()
        : $response->assertRedirect(route('auth.login'));

    $expect($this->delete(route('administration.users.destroy', $this->user)));
    // An unknown account must give the same answer.
    $expect($this->delete('/administration/users/999999'));

    $this->assertModelExists($this->user);
})->with(['guest' => false, 'user' => true]);
