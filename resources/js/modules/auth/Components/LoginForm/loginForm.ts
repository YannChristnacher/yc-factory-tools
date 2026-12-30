import { useForm } from '@inertiajs/vue3';
import { login } from '@/modules/auth/Services/auth.service';
import type { LoginFormData } from '@/modules/auth/Types/auth.type';

export const useLoginForm = () => {
    const form = useForm<LoginFormData>({
        email: '',
        password: '',
        remember: false,
    });

    const onSubmit = () => login(form);

    return { form, onSubmit };
};
