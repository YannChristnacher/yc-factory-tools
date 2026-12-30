<script setup lang="ts">
import { useTaskForm } from '@/modules/_example/Components/TaskForm/taskForm';

const { form, onSubmit } = useTaskForm();
</script>

<template>
    <form class="flex items-start gap-2" @submit.prevent="onSubmit">
        <UFormField :error="form.errors.title" class="flex-1">
            <UInput
                v-model="form.title"
                aria-label="Titre de la tâche"
                placeholder="Nouvelle tâche"
                class="w-full"
            />
        </UFormField>
        <UButton type="submit" label="Ajouter" :loading="form.processing" />
    </form>
</template>
