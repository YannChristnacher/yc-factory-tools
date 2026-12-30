<script setup lang="ts">
import { useUserMenu } from '@/modules/core/Components/UserMenu/userMenu';
import type { UserMenuProps } from '@/modules/core/Types/menu.type';

defineProps<UserMenuProps>();

const { label, items } = useUserMenu();
</script>

<template>
    <UDropdownMenu :items="items" :content="{ side: 'top', align: 'start' }">
        <UButton
            icon="i-lucide-circle-user-round"
            :label="collapsed ? undefined : label"
            :aria-label="label"
            :square="collapsed"
            :class="{ 'min-w-0 flex-1': !collapsed }"
            color="neutral"
            variant="ghost"
        />
    </UDropdownMenu>
</template>
