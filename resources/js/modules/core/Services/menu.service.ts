import { usePage } from '@inertiajs/vue3';
import type { NavigationMenuItem } from '@nuxt/ui';
import { computed, ref, watch } from 'vue';
import type { MenuEntry } from '@/modules/core/Types/menu.type';
import type { SharedProps } from '@/modules/core/Types/shared.type';

const toNavigationItem = (entry: MenuEntry): NavigationMenuItem => ({
    label: entry.label,
    // Identifies the group: the position changes when an item is hidden.
    value: entry.label,
    icon: entry.icon ?? undefined,
    to: entry.to ?? undefined,
    active: entry.active,
    children: entry.children.length
        ? entry.children.map(toNavigationItem)
        : undefined,
});

/** Gives the menu that the back sends with every page, and the groups that are open. */
export const useMenu = () => {
    const page = usePage<SharedProps>();

    const items = computed(() => page.props.menu.map(toNavigationItem));

    const openGroups = ref<string[]>([]);
    const activeGroup = computed(
        () =>
            page.props.menu.find(
                ({ active, children }) => active && children.length,
            )?.label,
    );

    // The URL is watched too: another page of a closed group must open it again.
    watch(
        [() => page.url, activeGroup],
        ([, group]) => {
            if (group && !openGroups.value.includes(group)) {
                openGroups.value = [...openGroups.value, group];
            }
        },
        { immediate: true },
    );

    return { items, openGroups };
};
