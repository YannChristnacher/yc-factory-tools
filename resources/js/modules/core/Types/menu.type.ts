/** Mirrors the entries built by App\Modules\Core\Services\MenuService. */
export interface MenuEntry {
    label: string;
    /** Always present on the first level. */
    icon: string | null;
    /** Null on a parent that only groups its children. */
    to: string | null;
    active: boolean;
    children: MenuEntry[];
}

export interface UserMenuProps {
    /** Only shows the icon. */
    collapsed?: boolean;
}
