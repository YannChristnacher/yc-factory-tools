import type { MenuEntry } from '@/modules/core/Types/menu.type';

/**
 * Mirrors the props shared by App\Modules\Core\Http\Middlewares\HandleInertiaRequests,
 * and by App\Modules\Auth\Http\Middlewares\ShareUser for "auth".
 * A type, not an interface: usePage() only accepts props with an index signature.
 */
export type SharedProps = {
    name: string;
    auth: {
        user: { name: string } | null;
    };
    menu: MenuEntry[];
};
