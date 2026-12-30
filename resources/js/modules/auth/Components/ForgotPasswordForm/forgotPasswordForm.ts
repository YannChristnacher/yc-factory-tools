import { useForm } from '@inertiajs/vue3';
import { requestResetLink } from '@/modules/auth/Services/auth.service';
import type { ForgotPasswordFormData } from '@/modules/auth/Types/auth.type';

export const useForgotPasswordForm = () => {
    const form = useForm<ForgotPasswordFormData>({ email: '' });

    const onSubmit = () => requestResetLink(form);

    return { form, onSubmit };
};
