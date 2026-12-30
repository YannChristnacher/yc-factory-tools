<?php

namespace App\Modules\Auth\Listeners;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserService;
use Illuminate\Auth\Events\Login;

/**
 * Laravel also sends this event when "Rester connecté" opens a new session.
 */
class RecordLastLogin
{
    public function __construct(private readonly UserService $users) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->users->recordLogin($event->user);
        }
    }
}
