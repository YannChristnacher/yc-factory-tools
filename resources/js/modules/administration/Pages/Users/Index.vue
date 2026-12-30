<script setup lang="ts">
import UserTable from '@/modules/administration/Components/UserTable/UserTable.vue';
import type { UserTableProps } from '@/modules/administration/Types/user.type';

defineProps<UserTableProps>();
</script>

<template>
    <UserTable :users="users" />
</template>
