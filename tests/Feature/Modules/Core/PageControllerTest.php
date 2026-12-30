<?php

use App\Modules\Auth\Models\User;
use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Http\Controllers\PageController;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Exceptions\InvalidBreadcrumbException;
use Diglactic\Breadcrumbs\Generator;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Inertia\Response;
use Inertia\Testing\AssertableInertia;

/**
 * Registers a route whose controller renders the given page.
 */
function routeRendering(PageDto $page, bool $withBreadcrumbs = true): void
{
    $controller = new class($page) extends PageController
    {
        public function __construct(private readonly PageDto $page) {}

        public function show(): Response
        {
            return $this->renderPage($this->page);
        }
    };

    Route::middleware('web')->get('/test-page', fn () => $controller->show())->name('test.page');

    if ($withBreadcrumbs) {
        Breadcrumbs::for('test.page', fn (Generator $trail) => $trail
            ->parent('home')
            ->push('Page'));
    }
}

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('sends the title, the subtitle, the breadcrumbs and the free props', function () {
    routeRendering(new PageDto(
        component: 'modules/core/Pages/Welcome',
        title: 'Titre',
        subtitle: 'Sous-titre',
        props: ['title' => 'Article', 'count' => 3],
    ));

    $this->get('/test-page')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/core/Pages/Welcome')
            ->where('page', [
                'title' => 'Titre',
                'subtitle' => 'Sous-titre',
                'breadcrumbs' => [['label' => 'Accueil', 'to' => '/'], ['label' => 'Page']],
            ])
            ->where('title', 'Article')
            ->where('count', 3));
});

test('sends a null subtitle when there is none', function () {
    routeRendering(new PageDto(component: 'modules/core/Pages/Welcome', title: 'Titre'));

    $this->get('/test-page')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('page.subtitle', null));
});

test('keeps the title and the breadcrumbs on a partial reload', function () {
    routeRendering(new PageDto(
        component: 'modules/core/Pages/Welcome',
        title: 'Titre',
        props: ['count' => 3, 'other' => 4],
    ));

    $this->get('/test-page')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('count', fn (AssertableInertia $reload) => $reload
                ->where('page.title', 'Titre')
                ->has('page.breadcrumbs', 2)
                ->where('count', 3)
                ->missing('other')));
});

test('fails outside production when the page has no breadcrumbs', function () {
    routeRendering(new PageDto(component: 'modules/core/Pages/Welcome', title: 'Titre'), withBreadcrumbs: false);

    expect(fn () => $this->withoutExceptionHandling()->get('/test-page'))
        ->toThrow(InvalidBreadcrumbException::class, 'test.page');
});

test('still displays a page without breadcrumbs in production', function () {
    Exceptions::fake();
    app()->detectEnvironment(fn () => 'production');
    routeRendering(new PageDto(component: 'modules/core/Pages/Welcome', title: 'Titre'), withBreadcrumbs: false);

    $this->get('/test-page')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('page.title', 'Titre')
            ->where('page.breadcrumbs', []));
});
