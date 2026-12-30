<script setup lang="ts">
import { usePasswordForm } from '@/modules/auth/Components/PasswordForm/passwordForm';

const { form, onSubmit } = usePasswordForm();
</script>

<template>
    <UCard>
        <template #header>
            <h2 class="font-semibold text-highlighted">Mot de passe</h2>
        </template>
        <form class="space-y-4" novalidate @submit.prevent="onSubmit">
            <UFormField
                label="Nouveau mot de passe"
                :error="form.errors.password"
            >
                <UInput
                    v-model="form.password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Confirmation du mot de passe">
                <UInput
                    v-model="form.password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>
            <UButton
                type="submit"
                label="Changer le mot de passe"
                :loading="form.processing"
            />
        </form>
    </UCard>
</template>
