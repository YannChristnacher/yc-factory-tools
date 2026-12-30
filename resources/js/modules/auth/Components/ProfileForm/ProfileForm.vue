<script setup lang="ts">
import { useProfileForm } from '@/modules/auth/Components/ProfileForm/profileForm';
import type { ProfileProps } from '@/modules/auth/Types/profile.type';

const props = defineProps<ProfileProps>();

const { form, onSubmit } = useProfileForm(props);
</script>

<template>
    <UCard>
        <template #header>
            <h2 class="font-semibold text-highlighted">Informations</h2>
        </template>
        <form class="space-y-4" novalidate @submit.prevent="onSubmit">
            <UFormField label="Prénom" :error="form.errors.first_name">
                <UInput
                    v-model="form.first_name"
                    name="first_name"
                    autocomplete="given-name"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Nom" :error="form.errors.last_name">
                <UInput
                    v-model="form.last_name"
                    name="last_name"
                    autocomplete="family-name"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Adresse email" :error="form.errors.email">
                <UInput
                    v-model="form.email"
                    type="email"
                    name="email"
                    autocomplete="username"
                    class="w-full"
                />
            </UFormField>
            <UButton
                type="submit"
                label="Enregistrer"
                :loading="form.processing"
            />
        </form>
    </UCard>
</template>
