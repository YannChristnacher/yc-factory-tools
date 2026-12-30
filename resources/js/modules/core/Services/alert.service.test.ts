import { reactive } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { useAlert } from '@/modules/core/Services/alert.service';

const usePage = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ usePage }));

describe('alert.service', () => {
    const page = reactive<{ flash: Record<string, unknown> }>({ flash: {} });

    beforeEach(() => {
        page.flash = {};
        usePage.mockReturnValue(page);
    });

    it('has no alert by default', () => {
        expect(useAlert().value).toBeNull();
    });

    it('follows the alert sent by the back', () => {
        const alert = useAlert();

        page.flash = { alert: { color: 'success', text: 'Done' } };
        expect(alert.value).toEqual({ color: 'success', text: 'Done' });

        page.flash = {};
        expect(alert.value).toBeNull();
    });
});
