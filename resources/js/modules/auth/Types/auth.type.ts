export interface LoginFormData {
    email: string;
    password: string;
    remember: boolean;
}

export interface ForgotPasswordFormData {
    email: string;
}

/** Mirrors the props sent by App\Modules\Auth\Http\Controllers\ResetPasswordController. */
export interface ResetPasswordProps {
    token: string;
    email: string;
}

export interface ResetPasswordFormData extends ResetPasswordProps {
    password: string;
    password_confirmation: string;
}
