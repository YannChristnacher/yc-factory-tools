import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import type { EffectScope } from 'vue';
import { effectScope, nextTick, ref } from 'vue';
import { useDataTableState } from '@/modules/core/Services/dataTable.service';
import type {
    DataTable,
    DataTableState,
} from '@/modules/core/Types/dataTable.type';

const get = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ router: { get } }));

const initial: DataTableState = {
    search: '',
    sort: 'date',
    direction: 'desc',
    page: 3,
    perPage: 10,
    filters: { role: null },
};

const table = ref<DataTable>({
    rows: [],
    state: initial,
    total: 50,
    sortable: ['date', 'name'],
    perPageOptions: [10, 25],
    filters: [],
});

const receive = async (state: Partial<DataTableState>) => {
    table.value = { ...table.value, state: { ...initial, ...state } };
    await nextTick();
};

const lastQuery = () => get.mock.lastCall?.[1];

describe('dataTable.service', () => {
    let scope: EffectScope;
    let service: ReturnType<typeof useDataTableState>;

    beforeEach(() => {
        vi.clearAllMocks();
        vi.useFakeTimers();
        vi.stubGlobal('window', { location: { pathname: '/any/table' } });
        table.value = { ...table.value, state: initial };
        scope = effectScope();
        service = scope.run(() => useDataTableState(() => table.value))!;
    });

    afterEach(() => {
        scope.stop();
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    it('changes the page and keeps the rest', () => {
        service.changePage(4);

        expect(get).toHaveBeenCalledWith(
            '/any/table',
            {
                search: undefined,
                sort: 'date',
                direction: 'desc',
                page: 4,
                per_page: 10,
                filters: {},
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    });

    it('goes back to the first page when the size or a filter changes', () => {
        service.changePerPage(25);
        expect(lastQuery()).toMatchObject({ page: 1, per_page: 25 });

        service.changeFilter('role', 'any-role');
        expect(lastQuery()).toMatchObject({
            page: 1,
            per_page: 25,
            filters: { role: 'any-role' },
        });

        service.changeFilter('role', null);
        expect(lastQuery()).toMatchObject({ filters: {} });
    });

    it('sorts on a new column, then reverses the order', () => {
        service.toggleSort('name');
        expect(lastQuery()).toMatchObject({ sort: 'name', direction: 'asc' });

        service.toggleSort('name');
        expect(lastQuery()).toMatchObject({ sort: 'name', direction: 'desc' });
    });

    it('searches once the user stops typing, from the first page', () => {
        service.changeSearch('mar');
        vi.advanceTimersByTime(200);
        service.changeSearch('marie');
        vi.advanceTimersByTime(299);
        expect(get).not.toHaveBeenCalled();

        vi.advanceTimersByTime(1);
        expect(get).toHaveBeenCalledOnce();
        expect(lastQuery()).toMatchObject({ search: 'marie', page: 1 });
    });

    it('sends the text being typed with another change, only once', () => {
        service.changeSearch('marie');
        service.toggleSort('name');
        vi.runAllTimers();

        expect(get).toHaveBeenCalledOnce();
        expect(lastQuery()).toMatchObject({ search: 'marie', sort: 'name' });
    });

    it('follows the back, without changing what is being typed', async () => {
        await receive({ page: 2, search: 'from the back' });
        expect(service.state.value).toMatchObject({
            page: 2,
            search: 'from the back',
        });

        service.changeSearch('marie c');
        await receive({ page: 1, search: 'marie' });
        expect(service.state.value).toMatchObject({
            page: 1,
            search: 'marie c',
        });
    });

    it('keeps the space at the end of the text, removed by the back', async () => {
        service.changeSearch('marie ');
        vi.runAllTimers();
        await receive({ search: 'marie' });

        expect(service.state.value.search).toBe('marie ');
    });

    it('does not search after leaving the page', () => {
        service.changeSearch('marie');
        scope.stop();
        vi.runAllTimers();

        expect(get).not.toHaveBeenCalled();
    });
});
