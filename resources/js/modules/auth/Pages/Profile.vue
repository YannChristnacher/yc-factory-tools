<script setup lang="ts">
import PasswordForm from '@/modules/auth/Components/PasswordForm/PasswordForm.vue';
import ProfileForm from '@/modules/auth/Components/ProfileForm/ProfileForm.vue';
import type { ProfileProps } from '@/modules/auth/Types/profile.type';

defineProps<ProfileProps>();
</script>

<template>
    <div class="max-w-2xl space-y-6">
        <ProfileForm :profile="profile" />
        <PasswordForm />
    </div>
</template>
