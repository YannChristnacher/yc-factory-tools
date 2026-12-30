<?php

use App\Modules\Administration\Http\Middlewares\RequireAdmin;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

test('reserves every route of the section to admins', function () {
    // The kernel gives the middleware groups to the router.
    app(Kernel::class);

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route) => str_starts_with($route->uri(), 'administration')
            || str_starts_with((string) $route->getName(), 'administration.'));
    $open = $routes->reject(fn (RouteDefinition $route) => in_array(RequireAdmin::class, Route::gatherRouteMiddleware($route), true));

    expect($routes)->not->toBeEmpty()
        ->and($open->map(fn (RouteDefinition $route) => $route->uri())->values()->all())->toBe([]);
});

test('sends a guest to the login', function () {
    $this->get(route('administration.users.index'))->assertRedirect(route('auth.login'));
});

test('forbids the section to other users', function () {
    $this->actingAs(User::factory()->create())->get(route('administration.users.index'))->assertForbidden();
});

test('closes the section as soon as the role is removed', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('administration.users.index'))->assertOk();

    app(UserService::class)->changeRole(User::query()->findOrFail($admin->id), UserRole::User);

    $this->actingAs($admin->fresh())->get(route('administration.users.index'))->assertForbidden();
});

test('shows the section in the menu to admins only', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('administration.users.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('menu', 3)
            ->where('menu.2.label', 'Administration')
            ->where('menu.2.active', true)
            ->has('menu.2.children', 1)
            ->where('menu.2.children.0.label', 'Utilisateurs')
            ->where('menu.2.children.0.to', '/administration/users')
            ->where('menu.2.children.0.active', true));

    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('menu', 2));
});
