import type { InertiaForm } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Modules/_Example/Http/Controllers/TaskController';
import type {
    Task,
    TaskFormData,
    TaskStatusOption,
} from '@/modules/_example/Types/task.type';

export const createTask = (form: InertiaForm<TaskFormData>): void => {
    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

export const changeTaskStatus = (
    task: Task,
    status: TaskStatusOption,
): void => {
    router.visit(update(task.id), {
        data: { status: status.value },
        preserveScroll: true,
    });
};

export const deleteTask = (task: Task): void => {
    router.visit(destroy(task.id), { preserveScroll: true });
};
