<?php

use App\Modules\_Example\Models\Task;
use App\Modules\Auth\Models\User;
use App\Modules\Core\Services\BreadcrumbService;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Exceptions\InvalidBreadcrumbException;
use Diglactic\Breadcrumbs\Exceptions\UnnamedRouteException;
use Diglactic\Breadcrumbs\Generator;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;

/**
 * Registers a route that returns its own breadcrumbs.
 */
function routeWithBreadcrumbs(string $uri, ?string $name = null): void
{
    $route = Route::middleware('web')->get($uri, fn (BreadcrumbService $breadcrumbs) => $breadcrumbs->current());

    if ($name !== null) {
        $route->name($name);
        // The name is set after the route is registered, so the lookup table must be rebuilt.
        Route::getRoutes()->refreshNameLookups();
    }
}

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('lists the parents with a link, then the current page without one', function () {
    routeWithBreadcrumbs('/test-page', 'test.page');
    Breadcrumbs::for('test.page', fn (Generator $trail) => $trail
        ->parent('example.tasks.index')
        ->push('Page', route('test.page')));

    $this->get('/test-page')->assertOk()->assertExactJson([
        ['label' => 'Accueil', 'to' => '/'],
        ['label' => 'Tâches', 'to' => '/example/tasks'],
        ['label' => 'Page'],
    ]);
});

test('gives the route parameters to the definition', function () {
    $task = Task::factory()->create(['title' => 'Écrire la doc']);
    Route::middleware('web')
        ->get('/test-tasks/{task}/edit', fn (Task $task, BreadcrumbService $breadcrumbs) => $breadcrumbs->current())
        ->name('test.tasks.edit');
    Breadcrumbs::for('test.tasks.edit', fn (Generator $trail, Task $task) => $trail
        ->push($task->title, url("/test-tasks/{$task->id}"))
        ->push('Modifier'));

    $this->get("/test-tasks/{$task->id}/edit")->assertOk()->assertExactJson([
        ['label' => 'Écrire la doc', 'to' => "/test-tasks/{$task->id}"],
        ['label' => 'Modifier'],
    ]);
});

test('makes internal links relative', function (string $path, string $expected) {
    routeWithBreadcrumbs('/test-page', 'test.page');
    Breadcrumbs::for('test.page', fn (Generator $trail) => $trail
        ->push('Parent', route('home').$path)
        ->push('Page'));

    $this->get('/test-page')->assertOk()->assertJsonPath('0.to', $expected);
})->with([
    'home' => ['', '/'],
    'home with a query' => ['?page=2', '/?page=2'],
    'path with a query' => ['/tasks?page=2', '/tasks?page=2'],
]);

test('keeps external links unchanged', function () {
    // The second one only starts like the URL of the application.
    $links = ['https://example.com/docs', route('home').'.example.com/docs'];
    routeWithBreadcrumbs('/test-page', 'test.page');
    Breadcrumbs::for('test.page', fn (Generator $trail) => $trail
        ->push('First', $links[0])
        ->push('Second', $links[1])
        ->push('Page'));

    $this->get('/test-page')->assertOk()
        ->assertJsonPath('0.to', $links[0])
        ->assertJsonPath('1.to', $links[1]);
});

test('fails outside production when the breadcrumbs cannot be found', function (?string $name, string $exception) {
    routeWithBreadcrumbs('/test-page', $name);

    expect(fn () => $this->withoutExceptionHandling()->get('/test-page'))->toThrow($exception);
})->with([
    'unnamed route' => [null, UnnamedRouteException::class],
    'missing definition' => ['test.page', InvalidBreadcrumbException::class],
]);

test('reports the problem and gives no breadcrumbs in production', function (?string $name, string $exception) {
    Exceptions::fake();
    app()->detectEnvironment(fn () => 'production');
    routeWithBreadcrumbs('/test-page', $name);

    $this->get('/test-page')->assertOk()->assertExactJson([]);

    Exceptions::assertReported($exception);
})->with([
    'unnamed route' => [null, UnnamedRouteException::class],
    'missing definition' => ['test.page', InvalidBreadcrumbException::class],
]);

test('loads the definitions of every module', function () {
    expect(config('breadcrumbs.files'))->toBe(glob(base_path('routes/breadcrumbs/*.php')))
        ->and(Breadcrumbs::exists('home'))->toBeTrue()
        ->and(Breadcrumbs::exists('example.tasks.index'))->toBeTrue();
});
