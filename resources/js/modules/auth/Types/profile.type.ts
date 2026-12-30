/** Mirrors App\Modules\Auth\Http\Resources\ProfileResource. */
export interface Profile {
    first_name: string;
    last_name: string;
    email: string;
}

export interface PasswordFormData {
    password: string;
    password_confirmation: string;
}

export interface ProfileProps {
    profile: Profile;
}
