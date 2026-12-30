<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Http\Requests\UpdatePasswordRequest;
use App\Modules\Auth\Services\UserService;
use App\Modules\Core\Services\AlertService;
use Illuminate\Http\RedirectResponse;

class ProfilePasswordController
{
    public function __construct(
        private readonly UserService $users,
        private readonly AlertService $alert,
    ) {}

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->users->changePassword($request->user(), $request->string('password')->value());

        $this->alert->success('Votre mot de passe a été modifié.');

        return to_route('auth.profile.edit');
    }
}
