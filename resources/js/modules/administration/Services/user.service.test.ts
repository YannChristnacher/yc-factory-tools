import type { InertiaForm } from '@inertiajs/vue3';
import { describe, expect, it, vi } from 'vite-plus/test';
import {
    createUser,
    deleteUser,
    updateUser,
} from '@/modules/administration/Services/user.service';
import type {
    UserFormData,
    UserRow,
} from '@/modules/administration/Types/user.type';

const visit = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ router: { visit } }));

describe('user.service', () => {
    it.each([
        {
            action: 'creates',
            send: createUser,
            route: { url: '/administration/users', method: 'post' },
        },
        {
            action: 'updates',
            send: (form: InertiaForm<UserFormData>) => updateUser(form, 7),
            route: { url: '/administration/users/7', method: 'put' },
        },
    ])(
        '$action a user, and only clears the passwords after an error',
        (test) => {
            const submit = vi.fn();
            const reset = vi.fn();

            test.send({
                submit,
                reset,
            } as unknown as InertiaForm<UserFormData>);

            const [route, options] = submit.mock.calls[0];
            expect(route).toEqual(test.route);
            expect(reset).not.toHaveBeenCalled();

            options.onError();
            expect(reset).toHaveBeenCalledExactlyOnceWith(
                'password',
                'password_confirmation',
            );
        },
    );

    it('deletes a user and keeps the state of the table', () => {
        const onFinish = vi.fn();

        deleteUser({ id: 7 } as UserRow, onFinish);

        expect(visit).toHaveBeenCalledExactlyOnceWith(
            { url: '/administration/users/7', method: 'delete' },
            { preserveState: true, onFinish },
        );
    });
});
