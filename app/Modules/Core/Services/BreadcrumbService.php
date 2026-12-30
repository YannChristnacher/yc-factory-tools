<?php

namespace App\Modules\Core\Services;

use Diglactic\Breadcrumbs\Exceptions\InvalidBreadcrumbException;
use Diglactic\Breadcrumbs\Exceptions\UnnamedRouteException;
use Diglactic\Breadcrumbs\Manager;
use Illuminate\Support\Collection;

class BreadcrumbService
{
    public function __construct(private readonly Manager $breadcrumbs) {}

    /**
     * Breadcrumbs of the current route, from the first parent to the current page.
     * Only the parents have a link.
     *
     * @return list<array{label: string, to?: string}>
     *
     * @throws InvalidBreadcrumbException
     * @throws UnnamedRouteException
     */
    public function current(): array
    {
        $items = $this->generate();
        $last = $items->count() - 1;

        // array_values() because PHPStan does not know that all() returns a list here.
        return array_values($items
            ->map(fn (object $item, int $index): array => $index === $last || $item->url === null
                ? ['label' => $item->title]
                : ['label' => $item->title, 'to' => $this->withoutOwnHost($item->url)])
            ->all());
    }

    /**
     * Nuxt UI treats any absolute URL as external: the link would reload the whole page
     * instead of going through Inertia.
     */
    private function withoutOwnHost(string $url): string
    {
        $host = request()->getSchemeAndHttpHost();

        if (! preg_match('~^'.preg_quote($host, '~').'(?=[/?#]|$)~', $url)) {
            return $url;
        }

        return '/'.ltrim(substr($url, strlen($host)), '/');
    }

    /**
     * @return Collection<int, object{title: string, url: string|null}>
     */
    private function generate(): Collection
    {
        try {
            return $this->breadcrumbs->generate();
        } catch (InvalidBreadcrumbException|UnnamedRouteException $exception) {
            // A forgotten definition must be noticed by developers, but must not break the page for users.
            if (! app()->isProduction()) {
                throw $exception;
            }

            report($exception);

            return new Collection;
        }
    }
}
