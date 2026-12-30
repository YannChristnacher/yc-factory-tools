import type { BadgeProps } from '@nuxt/ui';

/** The list of statuses, their labels and colors live in the PHP enum only. */
export interface TaskStatusOption {
    value: string;
    label: string;
    color: BadgeProps['color'];
}

/** Mirrors App\Modules\_Example\Http\Resources\TaskResource. */
export interface Task {
    id: number;
    title: string;
    status: TaskStatusOption;
    nextStatuses: TaskStatusOption[];
    can: {
        update: boolean;
        delete: boolean;
    };
}

export interface TaskFormData {
    title: string;
}

export interface IndexProps {
    tasks: Task[];
    remaining: number;
}

export interface TaskItemProps {
    task: Task;
}
