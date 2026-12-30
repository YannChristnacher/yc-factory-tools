import type { InertiaForm } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    changeTaskStatus,
    createTask,
    deleteTask,
} from '@/modules/_example/Services/task.service';
import type {
    Task,
    TaskFormData,
    TaskStatusOption,
} from '@/modules/_example/Types/task.type';

const visit = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ router: { visit } }));

const status: TaskStatusOption = {
    value: 'any-status',
    label: 'Any status',
    color: 'neutral',
};

const task: Task = {
    id: 7,
    title: 'Task',
    status,
    nextStatuses: [status],
    can: { update: true, delete: true },
};

describe('task.service', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('creates a task, then resets the form on success only', () => {
        const submit = vi.fn();
        const reset = vi.fn();

        createTask({ submit, reset } as unknown as InertiaForm<TaskFormData>);

        const [route, options] = submit.mock.calls[0];
        expect(route).toEqual({ url: '/example/tasks', method: 'post' });
        expect(reset).not.toHaveBeenCalled();

        options.onSuccess();
        expect(reset).toHaveBeenCalledOnce();
    });

    it('sends the new status', () => {
        changeTaskStatus(task, status);

        expect(visit).toHaveBeenCalledWith(
            { url: '/example/tasks/7', method: 'put' },
            { data: { status: 'any-status' }, preserveScroll: true },
        );
    });

    it('deletes the task', () => {
        deleteTask(task);

        expect(visit).toHaveBeenCalledWith(
            { url: '/example/tasks/7', method: 'delete' },
            { preserveScroll: true },
        );
    });
});
