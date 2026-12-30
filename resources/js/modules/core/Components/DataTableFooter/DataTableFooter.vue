<script setup lang="ts">
import { useDataTableFooter } from '@/modules/core/Components/DataTableFooter/dataTableFooter';
import type {
    DataTableFooterEmits,
    DataTableFooterProps,
} from '@/modules/core/Types/dataTable.type';

const props = defineProps<DataTableFooterProps>();
const emit = defineEmits<DataTableFooterEmits>();

const { range, perPageItems } = useDataTableFooter(props);
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <USelect
                :model-value="state.perPage"
                :items="perPageItems"
                aria-label="Nombre de lignes par page"
                class="min-w-36"
                @update:model-value="emit('perPage', $event)"
            />
            <span class="text-sm text-muted">{{ range }}</span>
        </div>
        <UPagination
            v-if="total > state.perPage"
            :page="state.page"
            :items-per-page="state.perPage"
            :total="total"
            @update:page="emit('page', $event)"
        />
    </div>
</template>
