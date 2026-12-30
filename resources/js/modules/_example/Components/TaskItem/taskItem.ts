import {
    changeTaskStatus,
    deleteTask,
} from '@/modules/_example/Services/task.service';
import type {
    TaskItemProps,
    TaskStatusOption,
} from '@/modules/_example/Types/task.type';

export const useTaskItem = (props: TaskItemProps) => {
    const onStatusClick = (status: TaskStatusOption) =>
        changeTaskStatus(props.task, status);

    const onDeleteClick = () => deleteTask(props.task);

    return { onStatusClick, onDeleteClick };
};
