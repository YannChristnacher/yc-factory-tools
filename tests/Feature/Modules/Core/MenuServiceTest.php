<?php

use App\Modules\Auth\Models\User;
use App\Modules\Core\Contracts\MenuDefinition;
use App\Modules\Core\Dtos\MenuItem;
use App\Modules\Core\Services\MenuService;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

beforeEach(function () {
    foreach (['first', 'second'] as $name) {
        Route::middleware('web')
            ->get("/test-{$name}", fn (MenuService $menu) => $menu->current())
            ->name("test.{$name}");
    }
    // The names are set after the routes are registered, so the lookup table must be rebuilt.
    Route::getRoutes()->refreshNameLookups();
});

function defineMenu(MenuItem ...$items): void
{
    app()->instance(MenuDefinition::class, new class(array_values($items)) implements MenuDefinition
    {
        /** @param list<MenuItem> $items */
        public function __construct(private readonly array $items) {}

        public function items(): array
        {
            return $this->items;
        }
    });
}

test('gives the items and their children in the order of the definition', function () {
    defineMenu(
        new MenuItem(title: 'Second', icon: 'i-lucide-star', route: 'test.second'),
        new MenuItem(title: 'Group', icon: 'i-lucide-folder', children: [
            new MenuItem(title: 'Home', route: 'home'),
            new MenuItem(title: 'First', icon: 'i-lucide-dot', route: 'test.first'),
        ]),
    );

    $this->get('/test-first')->assertOk()->assertExactJson([
        ['label' => 'Second', 'icon' => 'i-lucide-star', 'to' => '/test-second', 'active' => false, 'children' => []],
        ['label' => 'Group', 'icon' => 'i-lucide-folder', 'to' => null, 'active' => true, 'children' => [
            ['label' => 'Home', 'icon' => null, 'to' => '/', 'active' => false, 'children' => []],
            ['label' => 'First', 'icon' => 'i-lucide-dot', 'to' => '/test-first', 'active' => true, 'children' => []],
        ]],
    ]);
});

test('hides the items that are not visible, with their children', function () {
    defineMenu(
        new MenuItem(title: 'Hidden', icon: 'i-lucide-star', route: 'home', visible: false, children: [
            new MenuItem(title: 'Child of hidden', route: 'home'),
        ]),
        new MenuItem(title: 'Group', icon: 'i-lucide-star', children: [
            new MenuItem(title: 'Hidden child', route: 'home', visible: false),
            new MenuItem(title: 'Child', route: 'home'),
        ]),
    );

    $this->get('/test-first')->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.label', 'Group')
        ->assertJsonCount(1, '0.children')
        ->assertJsonPath('0.children.0.label', 'Child');
});

test('keeps a parent without visible children only when it has a route', function () {
    $hidden = new MenuItem(title: 'Hidden', route: 'home', visible: false);
    defineMenu(
        new MenuItem(title: 'Without route', icon: 'i-lucide-star', children: [$hidden]),
        new MenuItem(title: 'With route', icon: 'i-lucide-star', route: 'home', children: [$hidden]),
    );

    $this->get('/test-first')->assertOk()->assertJsonCount(1)->assertJsonPath('0.label', 'With route');
});

test('activates only the item of the current page', function (string $uri, array $active) {
    defineMenu(
        new MenuItem(title: 'Home', icon: 'i-lucide-star', route: 'home'),
        new MenuItem(title: 'First', icon: 'i-lucide-star', route: 'test.first'),
        new MenuItem(title: 'Second', icon: 'i-lucide-star', route: 'test.second'),
    );

    expect($this->get($uri)->assertOk()->json('*.active'))->toBe($active);
})->with([
    'first' => ['/test-first', [false, true, false]],
    'second with a query' => ['/test-second?page=2', [false, false, true]],
]);

test('refuses a first level item without icon, even when it is hidden', function () {
    defineMenu(new MenuItem(title: 'Item', route: 'home', visible: false));

    expect(fn () => $this->withoutExceptionHandling()->get('/test-first'))
        ->toThrow(InvalidArgumentException::class, 'The menu item [Item] needs an icon.');
});

test('fails outside production when a route does not exist', function () {
    defineMenu(new MenuItem(title: 'Item', icon: 'i-lucide-star', route: 'missing'));

    expect(fn () => $this->withoutExceptionHandling()->get('/test-first'))
        ->toThrow(RouteNotFoundException::class);
});

test('reports a missing route and removes the item in production', function () {
    Exceptions::fake();
    app()->detectEnvironment(fn () => 'production');
    defineMenu(
        new MenuItem(title: 'Broken', icon: 'i-lucide-star', route: 'missing'),
        new MenuItem(title: 'Group', icon: 'i-lucide-star', children: [
            new MenuItem(title: 'Broken child', route: 'missing'),
        ]),
        new MenuItem(title: 'Home', icon: 'i-lucide-star', route: 'home'),
    );

    $this->get('/test-first')->assertOk()->assertJsonCount(1)->assertJsonPath('0.label', 'Home');

    Exceptions::assertReported(RouteNotFoundException::class);
});

test('keeps an item active on the other pages that belong to it', function () {
    Route::get('/test-list', fn () => app(MenuService::class)->current())->name('test.list.index');
    Route::get('/test-list/create', fn () => app(MenuService::class)->current())->name('test.list.create');
    Route::getRoutes()->refreshNameLookups();
    defineMenu(new MenuItem(title: 'List', icon: 'i-lucide-star', route: 'test.list.index', activeOn: 'test.list.*'));

    expect($this->get('/test-list')->json('*.active'))->toBe([true])
        ->and($this->get('/test-list/create')->json('*.active'))->toBe([true])
        ->and($this->get('/test-first')->json('*.active'))->toBe([false]);
});
