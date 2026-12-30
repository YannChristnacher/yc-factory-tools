import type { BadgeProps } from '@nuxt/ui';
import type { DataTable } from '@/modules/core/Types/dataTable.type';

/** Mirrors App\Modules\Administration\Http\Resources\UserRowResource. */
export interface UserRow {
    id: number;
    name: string;
    email: string;
    role: { label: string; color: BadgeProps['color'] } | null;
    last_login_at: string | null;
    created_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
    };
}

export interface UserTableProps {
    users: DataTable<UserRow>;
}

/** The list of roles and their labels live in the PHP enum only. */
export interface RoleOption {
    value: string;
    label: string;
}

export interface UserFormData {
    first_name: string;
    last_name: string;
    email: string;
    role: string;
    password: string;
    password_confirmation: string;
}

export interface UserCreateProps {
    roles: RoleOption[];
    defaultRole: string;
}

/** Mirrors App\Modules\Administration\Http\Resources\UserFormResource. */
export interface EditedUser extends Omit<
    UserFormData,
    'password' | 'password_confirmation'
> {
    id: number;
}

export interface UserEditProps {
    user: EditedUser;
    roles: RoleOption[];
}

export interface UserFormProps {
    roles: RoleOption[];
    /** Missing for a new user. */
    user?: EditedUser;
    defaultRole?: string;
}

export interface DeleteUserModalProps {
    /** The modal is open when there is a user to delete. */
    user: UserRow | null;
}

export type DeleteUserModalEmits = (event: 'close') => void;
