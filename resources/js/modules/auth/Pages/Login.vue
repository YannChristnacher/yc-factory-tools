<script setup lang="ts">
import LoginForm from '@/modules/auth/Components/LoginForm/LoginForm.vue';
import { request } from '@/routes/auth/password';
</script>

<template>
    <LoginForm />
    <ULink
        :to="request.url()"
        class="mt-6 block text-center text-sm text-primary"
    >
        Mot de passe oublié ?
    </ULink>
</template>
