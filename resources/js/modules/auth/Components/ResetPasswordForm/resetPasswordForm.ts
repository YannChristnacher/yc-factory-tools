import { useForm } from '@inertiajs/vue3';
import { resetPassword } from '@/modules/auth/Services/auth.service';
import type {
    ResetPasswordFormData,
    ResetPasswordProps,
} from '@/modules/auth/Types/auth.type';

export const useResetPasswordForm = ({ token, email }: ResetPasswordProps) => {
    const form = useForm<ResetPasswordFormData>({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const onSubmit = () => resetPassword(form);

    return { form, onSubmit };
};
