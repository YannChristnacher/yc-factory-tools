<script setup lang="ts">
import UserForm from '@/modules/administration/Components/UserForm/UserForm.vue';
import type { UserCreateProps } from '@/modules/administration/Types/user.type';

defineProps<UserCreateProps>();
</script>

<template>
    <UserForm :roles="roles" :default-role="defaultRole" />
</template>
