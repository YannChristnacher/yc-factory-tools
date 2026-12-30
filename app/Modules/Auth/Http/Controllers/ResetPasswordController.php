<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Http\Requests\ResetPasswordRequest;
use App\Modules\Auth\Services\PasswordResetService;
use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Http\Controllers\PageController;
use App\Modules\Core\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ResetPasswordController extends PageController
{
    public function __construct(
        private readonly PasswordResetService $passwords,
        private readonly AlertService $alert,
    ) {}

    public function create(Request $request, string $token): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/auth/Pages/ResetPassword',
            title: 'Nouveau mot de passe',
            props: [
                'token' => $token,
                'email' => $request->string('email')->value(),
            ],
        ));
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $this->passwords->reset(
            email: $request->string('email')->value(),
            token: $request->string('token')->value(),
            password: $request->string('password')->value(),
        );

        $this->alert->success((string) __('passwords.reset'));

        return to_route('auth.login');
    }
}
