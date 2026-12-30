import type { InertiaForm } from '@inertiajs/vue3';
import { store as storeLinkRequest } from '@/actions/App/Modules/Auth/Http/Controllers/ForgotPasswordController';
import { store as storeLogin } from '@/actions/App/Modules/Auth/Http/Controllers/LoginController';
import { store as storePassword } from '@/actions/App/Modules/Auth/Http/Controllers/ResetPasswordController';
import type {
    ForgotPasswordFormData,
    LoginFormData,
    ResetPasswordFormData,
} from '@/modules/auth/Types/auth.type';

export const login = (form: InertiaForm<LoginFormData>): void => {
    form.submit(storeLogin(), {
        onFinish: () => form.reset('password'),
    });
};

export const requestResetLink = (
    form: InertiaForm<ForgotPasswordFormData>,
): void => {
    form.submit(storeLinkRequest(), {
        onSuccess: () => form.reset(),
    });
};

export const resetPassword = (
    form: InertiaForm<ResetPasswordFormData>,
): void => {
    form.submit(storePassword(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
