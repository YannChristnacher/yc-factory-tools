<script setup lang="ts">
import { useAppSidebar } from '@/modules/core/Components/AppSidebar/appSidebar';
import UserMenu from '@/modules/core/Components/UserMenu/UserMenu.vue';

const { appName, items, openGroups } = useAppSidebar();
</script>

<template>
    <UDashboardSidebar id="main" collapsible :default-size="16">
        <template #header="{ collapsed }">
            <img
                src="/imgs/logo.svg"
                :alt="collapsed ? appName : ''"
                class="size-8 shrink-0"
            />
            <span v-if="!collapsed" class="truncate font-semibold">
                {{ appName }}
            </span>
        </template>

        <template #default="{ collapsed }">
            <UNavigationMenu
                v-model="openGroups"
                :items="items"
                :collapsed="collapsed"
                orientation="vertical"
                aria-label="Menu principal"
                tooltip
                popover
            />
        </template>

        <template #footer="{ collapsed }">
            <div
                class="flex min-w-0 flex-1 items-center gap-1.5"
                :class="{ 'flex-col': collapsed }"
            >
                <UserMenu :collapsed="collapsed" />
                <UDashboardSidebarCollapse />
            </div>
        </template>
    </UDashboardSidebar>
</template>
