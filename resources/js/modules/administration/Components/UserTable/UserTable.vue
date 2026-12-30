<script setup lang="ts">
import DeleteUserModal from '@/modules/administration/Components/DeleteUserModal/DeleteUserModal.vue';
import { useUserTable } from '@/modules/administration/Components/UserTable/userTable';
import type { UserTableProps } from '@/modules/administration/Types/user.type';
import DataTable from '@/modules/core/Components/DataTable/DataTable.vue';

defineProps<UserTableProps>();

const {
    columns,
    lastLogin,
    createdAt,
    createUrl,
    editUserUrl,
    userToDelete,
    onDeleteClick,
    onDeleteClose,
} = useUserTable();
</script>

<template>
    <DataTable
        :table="users"
        :columns="columns"
        empty="Aucun utilisateur trouvé."
    >
        <template #toolbar>
            <UButton
                :to="createUrl"
                icon="i-lucide-plus"
                label="Nouvel utilisateur"
            />
        </template>
        <template #role="{ row }">
            <UBadge
                v-if="row.role"
                :color="row.role.color"
                :label="row.role.label"
                variant="subtle"
            />
        </template>
        <template #last_login_at="{ row }">
            {{ lastLogin(row.last_login_at) }}
        </template>
        <template #created_at="{ row }">
            {{ createdAt(row.created_at) }}
        </template>
        <template #actions="{ row }">
            <UButton
                v-if="row.can.update"
                :to="editUserUrl(row)"
                icon="i-lucide-pencil"
                color="neutral"
                variant="ghost"
                size="sm"
                :aria-label="`Modifier ${row.name}`"
            />
            <UButton
                v-if="row.can.delete"
                icon="i-lucide-trash-2"
                color="error"
                variant="ghost"
                size="sm"
                :aria-label="`Supprimer ${row.name}`"
                @click="onDeleteClick(row)"
            />
        </template>
    </DataTable>
    <DeleteUserModal :user="userToDelete" @close="onDeleteClose" />
</template>
