<script setup lang="ts" generic="T extends DataTableRow">
import { useDataTable } from '@/modules/core/Components/DataTable/dataTable';
import DataTableFooter from '@/modules/core/Components/DataTableFooter/DataTableFooter.vue';
import DataTableToolbar from '@/modules/core/Components/DataTableToolbar/DataTableToolbar.vue';
import type {
    DataTableProps,
    DataTableRow,
} from '@/modules/core/Types/dataTable.type';

const props = defineProps<DataTableProps<T>>();

const {
    state,
    tableColumns,
    sorting,
    isSortable,
    sortIcon,
    changeSearch,
    changeFilter,
    toggleSort,
    changePage,
    changePerPage,
} = useDataTable(props);
</script>

<template>
    <UCard :ui="{ body: 'p-0 sm:p-0' }">
        <template #header>
            <DataTableToolbar
                :state="state"
                :filters="table.filters"
                @search="changeSearch"
                @filter="changeFilter"
            >
                <slot name="toolbar" />
            </DataTableToolbar>
        </template>
        <UTable
            :data="table.rows"
            :columns="tableColumns"
            :sorting="sorting"
            :sorting-options="{ manualSorting: true }"
            :empty="empty ?? 'Aucun résultat.'"
        >
            <template
                v-for="column in columns"
                :key="column.key"
                #[`${column.key}-header`]
            >
                <UButton
                    v-if="isSortable(column.key)"
                    :label="column.label"
                    :trailing-icon="sortIcon(column.key)"
                    color="neutral"
                    variant="ghost"
                    class="-mx-2.5"
                    @click="toggleSort(column.key)"
                />
                <span v-else class="font-medium text-default">
                    {{ column.label }}
                </span>
            </template>
            <template
                v-for="column in columns"
                :key="column.key"
                #[`${column.key}-cell`]="{ row, getValue }"
            >
                <slot :name="column.key" :row="row.original as T">
                    {{ getValue() }}
                </slot>
            </template>
        </UTable>
        <template #footer>
            <DataTableFooter
                :state="state"
                :total="table.total"
                :per-page-options="table.perPageOptions"
                @page="changePage"
                @per-page="changePerPage"
            />
        </template>
    </UCard>
</template>
