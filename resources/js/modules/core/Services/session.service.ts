import { router } from '@inertiajs/vue3';
import { logout as logoutRoute } from '@/routes/auth';

export const logout = (): void => {
    router.visit(logoutRoute());
};
