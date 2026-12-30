<?php

namespace App\Modules\Auth\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class AuthService
{
    private const int MAX_FAILURES = 5;

    private const int BLOCK_SECONDS = 60;

    /**
     * @throws ValidationException
     */
    public function login(string $email, #[SensitiveParameter] string $password, bool $remember, string $ip): void
    {
        // Emails are stored in lowercase.
        $email = Str::lower($email);
        $key = "login:{$email}|{$ip}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES)) {
            $this->fail(__('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            RateLimiter::hit($key, self::BLOCK_SECONDS);

            // The same message whether the account exists or not.
            $this->fail(__('auth.failed'));
        }

        RateLimiter::clear($key);
    }

    /**
     * Auth::logout() would also disable "Rester connecté" on the other devices.
     */
    public function logout(): void
    {
        Auth::logoutCurrentDevice();
    }

    /**
     * @throws ValidationException
     */
    private function fail(mixed $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
