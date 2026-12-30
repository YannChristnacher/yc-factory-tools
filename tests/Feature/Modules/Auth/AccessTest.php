<?php

use App\Modules\_Example\Models\Task;
use App\Modules\Auth\Http\Middlewares\RequireLogin;
use App\Modules\Auth\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

test('sends a guest to the login, then to the page they asked for', function () {
    User::factory()->create(['email' => 'marie@example.com', 'password' => 'a-secret-password']);

    $this->get(route('example.tasks.index'))->assertRedirect(route('auth.login'));

    $this->post(route('auth.login.store'), ['email' => 'marie@example.com', 'password' => 'a-secret-password'])
        ->assertRedirect(route('example.tasks.index'));
    $this->get(route('example.tasks.index'))->assertOk();
});

test('protects every route outside auth, except the public ones', function () {
    // The kernel gives the middleware groups to the router.
    app(Kernel::class);

    $public = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RouteDefinition $route) => str_starts_with($route->uri(), 'auth/'))
        ->reject(fn (RouteDefinition $route) => in_array(RequireLogin::class, Route::gatherRouteMiddleware($route), true))
        ->map(fn (RouteDefinition $route) => $route->uri())
        ->unique()->values()->all();

    // Health check, and files that check a signed URL themselves.
    expect($public)->toEqualCanonicalizing(['up', 'storage/{path}']);
});

test('protects a new route without declaring anything', function (string $path) {
    Route::middleware('web')->get($path, fn () => 'secret');

    $this->get($path)->assertRedirect(route('auth.login'));
})->with(['/new-page', '/authors', '/example/auth/page']);

test('sends an action with an expired session to the login', function () {
    $task = Task::factory()->create();

    // 303, otherwise the browser would send DELETE to the login page.
    $this->delete(route('example.tasks.destroy', $task), [], ['X-Inertia' => 'true'])
        ->assertStatus(303)
        ->assertRedirect(route('auth.login'));

    $this->assertModelExists($task);
});

test('goes back with a message when the page has expired', function () {
    Route::middleware('web')->delete('/expired', fn () => throw new TokenMismatchException);

    $this->actingAs(User::factory()->create())
        ->from(route('home'))
        ->delete('/expired', [], ['X-Inertia' => 'true'])
        ->assertStatus(303)
        ->assertRedirect(route('home'));

    $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
        ->hasFlash('alert', ['color' => 'error', 'text' => 'La page avait expiré. Veuillez réessayer.']));
});
