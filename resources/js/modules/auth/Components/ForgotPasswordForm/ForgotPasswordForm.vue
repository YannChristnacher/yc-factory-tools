<script setup lang="ts">
import { useForgotPasswordForm } from '@/modules/auth/Components/ForgotPasswordForm/forgotPasswordForm';

const { form, onSubmit } = useForgotPasswordForm();
</script>

<template>
    <form class="space-y-4" novalidate @submit.prevent="onSubmit">
        <UFormField label="Adresse email" :error="form.errors.email">
            <UInput
                v-model="form.email"
                type="email"
                name="email"
                autocomplete="username"
                autofocus
                class="w-full"
            />
        </UFormField>
        <UButton
            type="submit"
            label="Recevoir un lien"
            :loading="form.processing"
            block
        />
    </form>
</template>
