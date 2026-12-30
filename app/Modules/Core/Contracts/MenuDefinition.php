<?php

namespace App\Modules\Core\Contracts;

use App\Modules\Core\Dtos\MenuItem;

/**
 * Implemented outside Core, because the menu refers to every module and Core must not depend on them.
 */
interface MenuDefinition
{
    /**
     * Called on every request, so the visibility can depend on the user.
     *
     * @return list<MenuItem>
     */
    public function items(): array;
}
