export interface DataTableRow {
    id: number;
}

export interface DataTableState {
    search: string;
    sort: string;
    direction: string;
    page: number;
    perPage: number;
    /** Null when the filter is not used. */
    filters: Record<string, string | null>;
}

export interface DataTableFilter {
    name: string;
    label: string;
    options: { value: string; label: string }[];
}

/** Mirrors the result of App\Modules\Core\Services\DataTableService. */
export interface DataTable<T = DataTableRow> {
    rows: T[];
    state: DataTableState;
    /** Number of results, on every page. */
    total: number;
    /** Keys of the columns that the back can sort. */
    sortable: string[];
    perPageOptions: number[];
    filters: DataTableFilter[];
}

export interface DataTableColumn {
    /** Field of the row, name of the cell slot, and name of the sort in the back. */
    key: string;
    label: string;
}

export interface DataTableProps<T> {
    table: DataTable<T>;
    columns: DataTableColumn[];
    /** Shown when there is no result. */
    empty?: string;
}

export interface DataTableToolbarProps {
    state: DataTableState;
    filters: DataTableFilter[];
}

export interface DataTableFooterProps {
    state: DataTableState;
    total: number;
    perPageOptions: number[];
}

export interface DataTableToolbarEmits {
    (event: 'search', text: string): void;
    (event: 'filter', name: string, value: string | null): void;
}

export interface DataTableFooterEmits {
    (event: 'page', page: number): void;
    (event: 'perPage', perPage: number): void;
}
