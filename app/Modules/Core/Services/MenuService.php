<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Contracts\MenuDefinition;
use App\Modules\Core\Dtos\MenuItem;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use InvalidArgumentException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * Entries mirror the MenuEntry interface in resources/js/modules/core/Types/menu.type.ts.
 *
 * @phpstan-type MenuChild array{label: string, icon: string|null, to: string|null, active: bool, children: list<mixed>}
 * @phpstan-type MenuEntry array{label: string, icon: string|null, to: string|null, active: bool, children: list<MenuChild>}
 */
class MenuService
{
    public function __construct(private readonly MenuDefinition $definition) {}

    /**
     * Menu of the current request, with the visible items only.
     *
     * @return list<MenuEntry>
     *
     * @throws InvalidArgumentException
     * @throws RouteNotFoundException
     * @throws UrlGenerationException
     */
    public function current(): array
    {
        $items = $this->definition->items();

        foreach ($items as $item) {
            if ($item->icon === null || trim($item->icon) === '') {
                throw new InvalidArgumentException("The menu item [{$item->title}] needs an icon.");
            }
        }

        return $this->entries($items);
    }

    /**
     * @param  list<MenuItem>  $items
     * @return list<MenuEntry>
     */
    private function entries(array $items): array
    {
        $entries = [];

        foreach ($items as $item) {
            $entry = $item->visible ? $this->entry($item) : null;

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * @return MenuEntry|null null when nothing would be left to click
     */
    private function entry(MenuItem $item): ?array
    {
        $to = $this->link($item);
        $children = $this->entries($item->children);

        if ($to === null && $children === []) {
            return null;
        }

        return [
            'label' => $item->title,
            'icon' => $item->icon,
            'to' => $to,
            // Decided here: Nuxt UI compares the start of the URL, so "/" would always be active.
            'active' => $this->isCurrent($item) || in_array(true, array_column($children, 'active'), true),
            'children' => $children,
        ];
    }

    private function isCurrent(MenuItem $item): bool
    {
        return request()->routeIs(...array_filter([$item->route, $item->activeOn]));
    }

    /**
     * Relative, because Nuxt UI treats any absolute URL as external and would reload the whole page.
     */
    private function link(MenuItem $item): ?string
    {
        if ($item->route === null) {
            return null;
        }

        try {
            return route($item->route, absolute: false);
        } catch (RouteNotFoundException|UrlGenerationException $exception) {
            // A wrong route must be noticed by developers, but must not break every page for users.
            if (! app()->isProduction()) {
                throw $exception;
            }

            report($exception);

            return null;
        }
    }
}
