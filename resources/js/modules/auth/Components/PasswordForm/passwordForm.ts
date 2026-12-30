import { useForm } from '@inertiajs/vue3';
import { changePassword } from '@/modules/auth/Services/profile.service';
import type { PasswordFormData } from '@/modules/auth/Types/profile.type';

export const usePasswordForm = () => {
    const form = useForm<PasswordFormData>({
        password: '',
        password_confirmation: '',
    });

    const onSubmit = () => changePassword(form);

    return { form, onSubmit };
};
