<script setup lang="ts">
import { useDataTableToolbar } from '@/modules/core/Components/DataTableToolbar/dataTableToolbar';
import type {
    DataTableToolbarEmits,
    DataTableToolbarProps,
} from '@/modules/core/Types/dataTable.type';

defineProps<DataTableToolbarProps>();
const emit = defineEmits<DataTableToolbarEmits>();

const { filterItems, toSelected, onFilterChange, onSearchInput } =
    useDataTableToolbar(emit);
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <UInput
            :model-value="state.search"
            type="search"
            icon="i-lucide-search"
            placeholder="Rechercher"
            aria-label="Rechercher"
            class="w-full sm:w-64"
            @update:model-value="onSearchInput"
        />
        <USelect
            v-for="filter in filters"
            :key="filter.name"
            :model-value="toSelected(state.filters[filter.name] ?? null)"
            :items="filterItems(filter)"
            :aria-label="filter.label"
            class="min-w-48"
            @update:model-value="onFilterChange(filter.name, $event)"
        />
        <div class="ms-auto">
            <slot />
        </div>
    </div>
</template>
