import { useForm } from '@inertiajs/vue3';
import {
    createUser,
    updateUser,
    userListUrl,
} from '@/modules/administration/Services/user.service';
import type {
    UserFormData,
    UserFormProps,
} from '@/modules/administration/Types/user.type';

export const useUserForm = ({ user, defaultRole }: UserFormProps) => {
    const form = useForm<UserFormData>({
        first_name: user?.first_name ?? '',
        last_name: user?.last_name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? defaultRole ?? '',
        password: '',
        password_confirmation: '',
    });

    const onSubmit = () =>
        user ? updateUser(form, user.id) : createUser(form);

    return { form, onSubmit, cancelUrl: userListUrl() };
};
