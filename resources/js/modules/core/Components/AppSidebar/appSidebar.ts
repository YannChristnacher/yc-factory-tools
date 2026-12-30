import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useMenu } from '@/modules/core/Services/menu.service';
import type { SharedProps } from '@/modules/core/Types/shared.type';

export const useAppSidebar = () => {
    const page = usePage<SharedProps>();
    const appName = computed(() => page.props.name);

    return { appName, ...useMenu() };
};
