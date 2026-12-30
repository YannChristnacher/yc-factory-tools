import type { InertiaForm } from '@inertiajs/vue3';
import { update } from '@/actions/App/Modules/Auth/Http/Controllers/ProfileController';
import { update as updatePassword } from '@/actions/App/Modules/Auth/Http/Controllers/ProfilePasswordController';
import type {
    PasswordFormData,
    Profile,
} from '@/modules/auth/Types/profile.type';

export const updateProfile = (form: InertiaForm<Profile>): void => {
    form.submit(update());
};

export const changePassword = (form: InertiaForm<PasswordFormData>): void => {
    form.submit(updatePassword(), {
        // On success, go up to the message; on error, stay on the form.
        preserveScroll: 'errors',
        // Not onFinish: after a success, the values just sent become the defaults.
        onSuccess: () => form.reset(),
        onError: () => form.reset(),
    });
};
