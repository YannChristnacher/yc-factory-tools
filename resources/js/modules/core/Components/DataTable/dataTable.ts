import type { TableColumn } from '@nuxt/ui';
import { computed } from 'vue';
import { useDataTableState } from '@/modules/core/Services/dataTable.service';
import type {
    DataTableProps,
    DataTableRow,
} from '@/modules/core/Types/dataTable.type';

export const useDataTable = <T extends DataTableRow>(
    props: DataTableProps<T>,
) => {
    const service = useDataTableState(() => props.table);
    const { state } = service;

    const isSortable = (key: string) => props.table.sortable.includes(key);

    const tableColumns = computed(() =>
        props.columns.map(({ key, label }): TableColumn<T> => ({
            id: key,
            header: label,
            accessorFn: (row) => row[key as keyof T],
            enableSorting: isSortable(key),
        })),
    );

    // Only tells screen readers which column is sorted: the back sorts the rows.
    const sorting = computed(() => [
        { id: state.value.sort, desc: state.value.direction === 'desc' },
    ]);

    const sortIcon = (key: string) => {
        if (state.value.sort !== key) {
            return 'i-lucide-arrow-up-down';
        }

        return state.value.direction === 'asc'
            ? 'i-lucide-arrow-up'
            : 'i-lucide-arrow-down';
    };

    return { ...service, tableColumns, sorting, isSortable, sortIcon };
};
