import type {
    DataTableFilter,
    DataTableToolbarEmits,
} from '@/modules/core/Types/dataTable.type';

/** The select cannot have an empty value. */
const ALL = '__all__';

export const useDataTableToolbar = (emit: DataTableToolbarEmits) => {
    const filterItems = (filter: DataTableFilter) => [
        { value: ALL, label: `${filter.label} : tous` },
        ...filter.options,
    ];

    const toSelected = (value: string | null) => value ?? ALL;

    const onFilterChange = (name: string, value: string) =>
        emit('filter', name, value === ALL ? null : value);

    const onSearchInput = (value: string | number | undefined) =>
        emit('search', String(value ?? ''));

    return { filterItems, toSelected, onFilterChange, onSearchInput };
};
