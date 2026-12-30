import type { InertiaForm } from '@inertiajs/vue3';
import { describe, expect, it, vi } from 'vite-plus/test';
import {
    changePassword,
    updateProfile,
} from '@/modules/auth/Services/profile.service';
import type {
    PasswordFormData,
    Profile,
} from '@/modules/auth/Types/profile.type';

describe('profile.service', () => {
    it('saves the profile', () => {
        const submit = vi.fn();

        updateProfile({ submit } as unknown as InertiaForm<Profile>);

        expect(submit).toHaveBeenCalledExactlyOnceWith({
            url: '/profile',
            method: 'put',
        });
    });

    it('changes the password, then clears both fields', () => {
        const submit = vi.fn();
        const reset = vi.fn();

        changePassword({
            submit,
            reset,
        } as unknown as InertiaForm<PasswordFormData>);

        const [route, options] = submit.mock.calls[0];
        expect(route).toEqual({ url: '/profile/password', method: 'put' });
        expect(options.preserveScroll).toBe('errors');
        expect(reset).not.toHaveBeenCalled();

        options.onError();
        expect(reset).toHaveBeenCalledTimes(1);

        // Not onFinish: after a success, reset() gives back the values just sent.
        options.onSuccess();
        expect(reset).toHaveBeenCalledTimes(2);
        expect(options.onFinish).toBeUndefined();
    });
});
