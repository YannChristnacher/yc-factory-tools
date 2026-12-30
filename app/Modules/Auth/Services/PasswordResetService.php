<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class PasswordResetService
{
    public function __construct(private readonly UserService $users) {}

    /**
     * Sent after the response: waiting for the mail server would reveal that the account exists.
     */
    public function sendLink(string $email): void
    {
        defer(fn () => Password::sendResetLink(['email' => Str::lower($email)]));
    }

    /**
     * @throws ValidationException
     */
    public function reset(
        string $email,
        #[SensitiveParameter] string $token,
        #[SensitiveParameter] string $password,
    ): void {
        $status = Password::reset(
            // Emails are stored in lowercase.
            ['email' => Str::lower($email), 'token' => $token, 'password' => $password],
            function (User $user, #[SensitiveParameter] string $password): void {
                $this->users->changePassword($user, $password);
            },
        );

        if ($status !== Password::PasswordReset) {
            // The same message for an unknown email: it must not reveal which accounts exist.
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }
    }
}
