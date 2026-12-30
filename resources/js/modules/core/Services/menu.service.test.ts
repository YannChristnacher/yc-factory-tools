import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, reactive } from 'vue';
import { useMenu } from '@/modules/core/Services/menu.service';
import type { MenuEntry } from '@/modules/core/Types/menu.type';

const usePage = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ usePage }));

const entry = (label: string, data: Partial<MenuEntry> = {}): MenuEntry => ({
    label,
    icon: 'any-icon',
    to: `/${label}`,
    active: false,
    children: [],
    ...data,
});

const group = (label: string, active: boolean) =>
    entry(label, { to: null, active, children: [entry('child', { active })] });

const visitPage = (url: string, menu: MenuEntry[]) => {
    const page = reactive({ url, props: { menu } });
    usePage.mockReturnValue(page);

    return page;
};

describe('menu.service', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('gives the entries in the format of Nuxt UI', () => {
        visitPage('/home', [
            entry('home', { active: true }),
            entry('group', {
                to: null,
                children: [entry('child', { icon: null })],
            }),
        ]);

        expect(useMenu().items.value).toEqual([
            {
                label: 'home',
                value: 'home',
                icon: 'any-icon',
                to: '/home',
                active: true,
            },
            {
                label: 'group',
                value: 'group',
                icon: 'any-icon',
                active: false,
                children: [
                    {
                        label: 'child',
                        value: 'child',
                        to: '/child',
                        active: false,
                    },
                ],
            },
        ]);
    });

    it('opens the group of the current page only', () => {
        visitPage('/child', [group('first', false), group('second', true)]);

        expect(useMenu().openGroups.value).toEqual(['second']);
    });

    it('opens the group of the next page and keeps the others open', async () => {
        const page = visitPage('/a', [
            group('first', true),
            group('second', false),
        ]);
        const { items, openGroups } = useMenu();

        page.url = '/b';
        page.props = { menu: [group('first', false), group('second', true)] };
        await nextTick();

        expect(openGroups.value).toEqual(['first', 'second']);
        expect(items.value.map(({ active }) => active)).toEqual([false, true]);
    });

    it('keeps a group closed when the same page is reloaded', async () => {
        const page = visitPage('/a', [group('first', true)]);
        const { openGroups } = useMenu();

        openGroups.value = [];
        page.props = { menu: [group('first', true)] };
        await nextTick();

        expect(openGroups.value).toEqual([]);
    });

    it('opens the group again on another of its pages', async () => {
        const page = visitPage('/a', [group('first', true)]);
        const { openGroups } = useMenu();

        openGroups.value = [];
        page.url = '/b';
        await nextTick();

        expect(openGroups.value).toEqual(['first']);
    });
});
