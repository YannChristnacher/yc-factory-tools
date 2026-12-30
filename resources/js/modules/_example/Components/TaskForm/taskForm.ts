import { useForm } from '@inertiajs/vue3';
import { createTask } from '@/modules/_example/Services/task.service';
import type { TaskFormData } from '@/modules/_example/Types/task.type';

export const useTaskForm = () => {
    const form = useForm<TaskFormData>({ title: '' });

    const onSubmit = () => createTask(form);

    return { form, onSubmit };
};
