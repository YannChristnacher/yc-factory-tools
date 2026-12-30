<script setup lang="ts">
import { useLoginForm } from '@/modules/auth/Components/LoginForm/loginForm';

const { form, onSubmit } = useLoginForm();
</script>

<template>
    <!-- The back validates: the browser would show its own messages first. -->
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
        <UFormField label="Mot de passe" :error="form.errors.password">
            <UInput
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="current-password"
                class="w-full"
            />
        </UFormField>
        <UCheckbox v-model="form.remember" label="Rester connecté" />
        <UButton
            type="submit"
            label="Se connecter"
            :loading="form.processing"
            block
        />
    </form>
</template>
