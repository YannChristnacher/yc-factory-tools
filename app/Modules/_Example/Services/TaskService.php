<?php

namespace App\Modules\_Example\Services;

use App\Modules\_Example\Enums\TaskStatus;
use App\Modules\_Example\Models\Task;
use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TaskService
{
    /**
     * @return Collection<int, Task>
     */
    public function listFor(User $user): Collection
    {
        return Task::query()
            ->where(fn ($query) => $query
                ->whereNull('user_id')
                ->orWhere('user_id', $user->id))
            ->latest('id')
            ->get();
    }

    /**
     * @param  Collection<int, Task>  $tasks
     */
    public function countRemaining(Collection $tasks): int
    {
        return $tasks->where('status', '!==', TaskStatus::Done)->count();
    }

    public function create(string $title, User $user): Task
    {
        $task = new Task(['title' => $title, 'status' => TaskStatus::Todo]);
        $task->user()->associate($user);
        $task->save();

        return $task;
    }

    /**
     * @throws ValidationException
     */
    public function changeStatus(Task $task, TaskStatus $status): Task
    {
        if (! $task->status->canBecome($status)) {
            throw ValidationException::withMessages([
                'status' => "Une tâche « {$task->status->label()} » ne peut pas passer à « {$status->label()} ».",
            ]);
        }

        $task->update(['status' => $status]);

        return $task;
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }
}
