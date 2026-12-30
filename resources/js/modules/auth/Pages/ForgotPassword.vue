<script setup lang="ts">
import ForgotPasswordForm from '@/modules/auth/Components/ForgotPasswordForm/ForgotPasswordForm.vue';
import { login } from '@/routes/auth';
</script>

<template>
    <ForgotPasswordForm />
    <ULink
        :to="login.url()"
        class="mt-6 block text-center text-sm text-primary"
    >
        Retour à la connexion
    </ULink>
</template>
