import { ref, watch } from 'vue';
import { deleteUser } from '@/modules/administration/Services/user.service';
import type {
    DeleteUserModalEmits,
    DeleteUserModalProps,
} from '@/modules/administration/Types/user.type';

export const useDeleteUserModal = (
    props: DeleteUserModalProps,
    emit: DeleteUserModalEmits,
) => {
    const processing = ref(false);

    // Kept during the closing animation, when there is no user any more.
    const name = ref('');
    watch(
        () => props.user,
        (user) => {
            name.value = user ? `${user.name} (${user.email})` : name.value;
        },
    );

    const onOpenChange = (open: boolean) => {
        if (!open) {
            emit('close');
        }
    };

    const onConfirm = () => {
        if (!props.user) {
            return;
        }

        processing.value = true;
        deleteUser(props.user, () => {
            processing.value = false;
            emit('close');
        });
    };

    return { name, processing, onOpenChange, onConfirm };
};
