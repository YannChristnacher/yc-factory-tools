<script setup lang="ts">
import { useTaskItem } from '@/modules/_example/Components/TaskItem/taskItem';
import type { TaskItemProps } from '@/modules/_example/Types/task.type';

const props = defineProps<TaskItemProps>();

const { onStatusClick, onDeleteClick } = useTaskItem(props);
</script>

<template>
    <li class="flex flex-wrap items-center gap-2 py-3">
        <span class="flex-1">{{ task.title }}</span>
        <UBadge
            :color="task.status.color"
            :label="task.status.label"
            variant="subtle"
        />
        <template v-if="task.can.update">
            <UButton
                v-for="status in task.nextStatuses"
                :key="status.value"
                :label="status.label"
                color="neutral"
                variant="outline"
                size="xs"
                @click="onStatusClick(status)"
            />
        </template>
        <UButton
            v-if="task.can.delete"
            label="Supprimer"
            color="error"
            variant="ghost"
            size="xs"
            @click="onDeleteClick"
        />
    </li>
</template>
