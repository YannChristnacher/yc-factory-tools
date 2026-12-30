import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { reactive } from 'vue';
import { usePageMeta } from '@/modules/core/Services/page.service';
import type { PageMeta } from '@/modules/core/Types/page.type';

const usePage = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ usePage }));

const visitPage = (meta: PageMeta) => {
    const page = reactive({ props: { page: meta } });
    usePage.mockReturnValue(page);

    return page;
};

describe('page.service', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('gives the title and the subtitle of the page', () => {
        visitPage({ title: 'Title', subtitle: 'Subtitle', breadcrumbs: [] });

        const { title, subtitle } = usePageMeta();

        expect(title.value).toBe('Title');
        expect(subtitle.value).toBe('Subtitle');
    });

    it('gives a null subtitle when the page has none', () => {
        visitPage({ title: 'Title', subtitle: null, breadcrumbs: [] });

        expect(usePageMeta().subtitle.value).toBeNull();
    });

    it('gives the breadcrumbs of the page', () => {
        const breadcrumbs = [{ label: 'Home', to: '/' }, { label: 'Title' }];
        visitPage({ title: 'Title', subtitle: null, breadcrumbs });

        expect(usePageMeta().breadcrumbs.value).toEqual(breadcrumbs);
    });

    it('gives an empty list when the page has no breadcrumbs', () => {
        visitPage({ title: 'Title', subtitle: null, breadcrumbs: [] });

        expect(usePageMeta().breadcrumbs.value).toEqual([]);
    });

    it('hides the breadcrumbs that only repeat the title', () => {
        const page = visitPage({
            title: 'Home',
            subtitle: null,
            breadcrumbs: [],
        });
        const { hasBreadcrumbs } = usePageMeta();
        expect(hasBreadcrumbs.value).toBe(false);

        page.props = {
            page: {
                title: 'Home',
                subtitle: null,
                breadcrumbs: [{ label: 'Home' }],
            },
        };
        expect(hasBreadcrumbs.value).toBe(false);

        page.props = {
            page: {
                title: 'Title',
                subtitle: null,
                breadcrumbs: [{ label: 'Home', to: '/' }, { label: 'Title' }],
            },
        };
        expect(hasBreadcrumbs.value).toBe(true);
    });

    it('follows the navigation', () => {
        const page = visitPage({
            title: 'First',
            subtitle: 'Subtitle',
            breadcrumbs: [{ label: 'First' }],
        });
        const { title, subtitle, breadcrumbs } = usePageMeta();
        expect(title.value).toBe('First');
        expect(breadcrumbs.value).toEqual([{ label: 'First' }]);

        page.props = {
            page: {
                title: 'Second',
                subtitle: null,
                breadcrumbs: [{ label: 'First', to: '/' }, { label: 'Second' }],
            },
        };

        expect(title.value).toBe('Second');
        expect(subtitle.value).toBeNull();
        expect(breadcrumbs.value).toEqual([
            { label: 'First', to: '/' },
            { label: 'Second' },
        ]);
    });
});
