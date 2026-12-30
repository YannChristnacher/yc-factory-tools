<?php

namespace App\Modules\Auth\Policies;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;

/**
 * Admins cannot act on their own account, except from the profile: they could lose their
 * access by mistake, and leave the application without any admin.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, User $target): bool
    {
        return $this->managesOther($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->managesOther($user, $target);
    }

    private function managesOther(User $user, User $target): bool
    {
        return $user->hasRole(UserRole::Admin) && ! $user->is($target);
    }
}
