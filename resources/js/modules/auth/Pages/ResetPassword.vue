<script setup lang="ts">
import ResetPasswordForm from '@/modules/auth/Components/ResetPasswordForm/ResetPasswordForm.vue';
import type { ResetPasswordProps } from '@/modules/auth/Types/auth.type';
import { request } from '@/routes/auth/password';

defineProps<ResetPasswordProps>();
</script>

<template>
    <ResetPasswordForm :token="token" :email="email" />
    <ULink
        :to="request.url()"
        class="mt-6 block text-center text-sm text-primary"
    >
        Demander un nouveau lien
    </ULink>
</template>
