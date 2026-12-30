<?php

use Symfony\Component\Finder\Finder;

/**
 * Matches Inertia::render(), inertia() and Route::inertia(). Inertia::defer() and the like
 * stay allowed, because controllers need them in their props.
 */
const DIRECT_RENDERING = '/\bInertia::render\s*\(|\binertia\s*\(/';

test('renders pages through PageController only', function () {
    $root = dirname(__DIR__, 4);
    $files = Finder::create()->files()->name('*.php')->in(["{$root}/app", "{$root}/routes"])
        ->notPath('Modules/Core/Http/Controllers/PageController.php')
        ->contains(DIRECT_RENDERING);

    $offenders = array_map(
        fn (SplFileInfo $file) => substr($file->getPathname(), strlen($root) + 1),
        array_values(iterator_to_array($files)),
    );

    expect($offenders)->toBe([], 'These files must extend PageController and call renderPage().');
});

test('detects every way to render a page directly', function (string $code, bool $detected) {
    expect((bool) preg_match(DIRECT_RENDERING, $code))->toBe($detected);
})->with([
    'facade' => ["Inertia::render('Page')", true],
    'helper' => ["inertia('Page')", true],
    'helper instance' => ["inertia()->render('Page')", true],
    'route' => ["Route::inertia('/', 'Page')", true],
    'deferred prop' => ['Inertia::defer(fn () => 1)', false],
    'parent controller' => ['$this->renderPage($page)', false],
]);
