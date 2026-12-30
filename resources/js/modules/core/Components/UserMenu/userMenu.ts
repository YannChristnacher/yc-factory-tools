import { usePage } from '@inertiajs/vue3';
import type { DropdownMenuItem } from '@nuxt/ui';
import { computed } from 'vue';
import { logout } from '@/modules/core/Services/session.service';
import type { SharedProps } from '@/modules/core/Types/shared.type';
import { edit as editProfile } from '@/routes/auth/profile';

export const useUserMenu = () => {
    const page = usePage<SharedProps>();
    const label = computed(() => page.props.auth.user?.name ?? 'Mon compte');

    const items: DropdownMenuItem[] = [
        { label: 'Profil', icon: 'i-lucide-user-round', to: editProfile.url() },
        { label: 'Déconnexion', icon: 'i-lucide-log-out', onSelect: logout },
    ];

    return { label, items };
};
