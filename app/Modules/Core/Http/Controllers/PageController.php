<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Services\BreadcrumbService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Parent of every controller that displays a page.
 */
abstract class PageController
{
    protected function renderPage(PageDto $page): Response
    {
        return Inertia::render($page->component, [
            ...$page->props,
            // Always sent, otherwise a partial reload could leave an outdated title.
            'page' => Inertia::always([
                ...$page->meta(),
                // Resolved here rather than injected: child controllers define their own constructor.
                'breadcrumbs' => app(BreadcrumbService::class)->current(),
            ]),
        ]);
    }
}
