<script setup lang="ts">
import UserForm from '@/modules/administration/Components/UserForm/UserForm.vue';
import type { UserEditProps } from '@/modules/administration/Types/user.type';

defineProps<UserEditProps>();
</script>

<template>
    <UserForm :user="user" :roles="roles" />
</template>
