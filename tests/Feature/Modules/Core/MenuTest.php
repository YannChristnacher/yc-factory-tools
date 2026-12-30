<?php

use App\Modules\Auth\Models\User;
use App\Modules\Core\Contracts\MenuDefinition;
use App\Modules\Core\Dtos\MenuItem;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('sends the menu with every page', function (string $route, array $active) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('menu', 2)
            ->where('menu.0.label', 'Accueil')
            ->where('menu.0.to', '/')
            ->where('menu.0.active', $active[0])
            ->where('menu.1.label', 'Tâches')
            ->where('menu.1.to', '/example/tasks')
            ->where('menu.1.active', $active[1]));
})->with([
    'home' => ['home', [true, false]],
    'tasks' => ['example.tasks.index', [false, true]],
]);

test('hides the example in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('menu', 1)
            ->where('menu.0.label', 'Accueil'));
});

test('adapts the menu to the rights of the user', function () {
    [$admin, $other] = User::factory()->count(2)->create();
    Gate::define('administrate', fn (User $user) => $user->is($admin));
    app()->bind(MenuDefinition::class, fn () => new class implements MenuDefinition
    {
        public function items(): array
        {
            return [
                new MenuItem(title: 'Home', icon: 'i-lucide-star', route: 'home'),
                new MenuItem(title: 'Admin', icon: 'i-lucide-star', route: 'home', visible: Gate::allows('administrate')),
            ];
        }
    });

    $this->actingAs($admin)->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('menu', 2)->where('menu.1.label', 'Admin'));
    $this->actingAs($other)->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('menu', 1)->where('menu.0.label', 'Home'));
});
