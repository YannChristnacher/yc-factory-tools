<?php

namespace App\Menu;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Contracts\MenuDefinition;
use App\Modules\Core\Dtos\MenuItem;
use Illuminate\Support\Facades\Gate;

/**
 * The menu of the application: the only file to change to add, move or hide an item.
 *
 * Write the icon names in full: the front build reads this file to know which ones to include.
 */
class AppMenu implements MenuDefinition
{
    public function items(): array
    {
        return [
            new MenuItem(
                title: 'Accueil',
                icon: 'i-lucide-house',
                route: 'home',
            ),
            new MenuItem(
                title: 'Tâches',
                icon: 'i-lucide-list-checks',
                route: 'example.tasks.index',
                // The page itself is not available in production.
                visible: ! app()->isProduction(),
            ),
            // Hidden with its last visible child.
            new MenuItem(
                title: 'Administration',
                icon: 'i-lucide-shield',
                children: [
                    new MenuItem(
                        title: 'Utilisateurs',
                        icon: 'i-lucide-users',
                        route: 'administration.users.index',
                        visible: Gate::allows('viewAny', User::class),
                        activeOn: 'administration.users.*',
                    ),
                ],
            ),
        ];
    }
}
