import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Alert } from '@/modules/core/Types/alert.type';

/** Gives the message that the back sends once, after an action. */
export const useAlert = () => {
    const page = usePage();

    return computed(
        () => (page.flash as { alert?: Alert } | undefined)?.alert ?? null,
    );
};
