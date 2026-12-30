<script setup lang="ts">
import TaskForm from '@/modules/_example/Components/TaskForm/TaskForm.vue';
import TaskItem from '@/modules/_example/Components/TaskItem/TaskItem.vue';
import type { IndexProps } from '@/modules/_example/Types/task.type';

defineProps<IndexProps>();
</script>

<template>
    <UCard class="max-w-2xl">
        <template #header>
            <p class="text-sm text-muted">Restantes : {{ remaining }}</p>
        </template>
        <TaskForm />
        <UAlert
            v-if="$page.props.errors.status"
            :title="$page.props.errors.status"
            color="error"
            variant="subtle"
            class="mt-4"
        />
        <ul v-if="tasks.length" class="mt-4 divide-y divide-default">
            <TaskItem v-for="task in tasks" :key="task.id" :task="task" />
        </ul>
        <p v-else class="mt-4 text-muted">Aucune tâche.</p>
    </UCard>
</template>
