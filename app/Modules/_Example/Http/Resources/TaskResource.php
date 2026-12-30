<?php

namespace App\Modules\_Example\Http\Resources;

use App\Modules\_Example\Enums\TaskStatus;
use App\Modules\_Example\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * Mirrors the Task interface in resources/js/modules/_example/Types/task.type.ts.
 *
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->statusOption($this->status),
            'nextStatuses' => array_map($this->statusOption(...), $this->status->nextStatuses()),
            'can' => [
                'update' => Gate::allows('update', $this->resource),
                'delete' => Gate::allows('delete', $this->resource),
            ],
        ];
    }

    /**
     * @return array{value: string, label: string, color: string}
     */
    private function statusOption(TaskStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'color' => $status->color()];
    }
}
