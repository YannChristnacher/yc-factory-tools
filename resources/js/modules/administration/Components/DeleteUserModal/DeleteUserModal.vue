<script setup lang="ts">
import { useDeleteUserModal } from '@/modules/administration/Components/DeleteUserModal/deleteUserModal';
import type {
    DeleteUserModalEmits,
    DeleteUserModalProps,
} from '@/modules/administration/Types/user.type';

const props = defineProps<DeleteUserModalProps>();
const emit = defineEmits<DeleteUserModalEmits>();

const { name, processing, onOpenChange, onConfirm } = useDeleteUserModal(
    props,
    emit,
);
</script>

<template>
    <UModal
        :open="user !== null"
        title="Supprimer l’utilisateur"
        :description="`Le compte de ${name} et ses données seront supprimés. Cette action est définitive.`"
        :ui="{ footer: 'justify-end' }"
        @update:open="onOpenChange"
    >
        <template #footer>
            <UButton
                label="Annuler"
                color="neutral"
                variant="ghost"
                :disabled="processing"
                @click="onOpenChange(false)"
            />
            <UButton
                label="Supprimer"
                color="error"
                :loading="processing"
                @click="onConfirm"
            />
        </template>
    </UModal>
</template>
