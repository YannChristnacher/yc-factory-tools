<script setup lang="ts">
import { useResetPasswordForm } from '@/modules/auth/Components/ResetPasswordForm/resetPasswordForm';
import type { ResetPasswordProps } from '@/modules/auth/Types/auth.type';

const props = defineProps<ResetPasswordProps>();

const { form, onSubmit } = useResetPasswordForm(props);
</script>

<template>
    <form class="space-y-4" novalidate @submit.prevent="onSubmit">
        <!-- Read-only: the link is only valid for this address. -->
        <UFormField label="Adresse email" :error="form.errors.email">
            <UInput
                v-model="form.email"
                type="email"
                name="email"
                autocomplete="username"
                readonly
                class="w-full"
            />
        </UFormField>
        <UFormField label="Nouveau mot de passe" :error="form.errors.password">
            <UInput
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="new-password"
                autofocus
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
            block
        />
    </form>
</template>
