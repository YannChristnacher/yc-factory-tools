<?php

namespace Database\Factories;

use App\Modules\_Example\Enums\TaskStatus;
use App\Modules\_Example\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'status' => TaskStatus::Todo,
        ];
    }

    public function done(): static
    {
        return $this->state(['status' => TaskStatus::Done]);
    }
}
