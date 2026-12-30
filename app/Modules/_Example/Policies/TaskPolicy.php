<?php

namespace App\Modules\_Example\Policies;

use App\Modules\_Example\Models\Task;
use App\Modules\Auth\Models\User;

class TaskPolicy
{
    public function update(User $user, Task $task): bool
    {
        return $this->ownsOrIsPublic($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->ownsOrIsPublic($user, $task);
    }

    private function ownsOrIsPublic(User $user, Task $task): bool
    {
        return $task->user_id === null || $task->user_id === $user->id;
    }
}
