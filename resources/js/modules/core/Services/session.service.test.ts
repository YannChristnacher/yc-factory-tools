import { describe, expect, it, vi } from 'vite-plus/test';
import { logout } from '@/modules/core/Services/session.service';

const visit = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ router: { visit } }));

describe('session.service', () => {
    it('logs out with a POST request', () => {
        logout();

        expect(visit).toHaveBeenCalledExactlyOnceWith({
            url: '/logout',
            method: 'post',
        });
    });
});
