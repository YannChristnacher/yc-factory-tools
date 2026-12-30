import { router } from '@inertiajs/vue3';
import { onScopeDispose, ref, watch } from 'vue';
import type {
    DataTable,
    DataTableState,
} from '@/modules/core/Types/dataTable.type';

const SEARCH_DELAY = 300;

const usedFilters = (filters: DataTableState['filters']) =>
    Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== null),
    );

/** The state lives in the URL: the page can be reloaded or shared. */
const visit = (state: DataTableState): void => {
    router.get(
        window.location.pathname,
        {
            search: state.search || undefined,
            sort: state.sort,
            direction: state.direction,
            page: state.page,
            per_page: state.perPage,
            filters: usedFilters(state.filters),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

/** Same cleaning as in the back. */
const squish = (text: string) => text.trim().replace(/\s+/g, ' ');

/** Asks the back for other rows when the search, a filter, the sort or the page changes. */
export const useDataTableState = <T>(table: () => DataTable<T>) => {
    // A copy, so that a change is not lost when another one follows before the response.
    const state = ref<DataTableState>({ ...table().state });
    let timer: ReturnType<typeof setTimeout> | undefined;

    const cancelSearch = () => {
        clearTimeout(timer);
        timer = undefined;
    };

    watch(
        () => table().state,
        (next) => {
            const typed = state.value.search;
            const keepsTyped =
                timer !== undefined || squish(typed) === next.search;
            state.value = { ...next, search: keepsTyped ? typed : next.search };
        },
    );

    // Otherwise a pending search would run on the next page.
    onScopeDispose(cancelSearch);

    const change = (changes: Partial<DataTableState>) => {
        cancelSearch();
        state.value = { ...state.value, page: 1, ...changes };
        visit(state.value);
    };

    const changeSearch = (search: string) => {
        cancelSearch();
        state.value = { ...state.value, search };
        timer = setTimeout(() => change({}), SEARCH_DELAY);
    };

    const toggleSort = (sort: string) => {
        const reverses =
            state.value.sort === sort && state.value.direction === 'asc';
        change({ sort, direction: reverses ? 'desc' : 'asc' });
    };

    const changeFilter = (name: string, value: string | null) =>
        change({ filters: { ...state.value.filters, [name]: value } });

    const changePage = (page: number) => change({ page });

    const changePerPage = (perPage: number) => change({ perPage });

    return {
        state,
        changeSearch,
        toggleSort,
        changeFilter,
        changePage,
        changePerPage,
    };
};
