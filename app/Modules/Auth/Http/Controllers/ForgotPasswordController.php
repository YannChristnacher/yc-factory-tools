<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Http\Requests\ForgotPasswordRequest;
use App\Modules\Auth\Services\PasswordResetService;
use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Http\Controllers\PageController;
use App\Modules\Core\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class ForgotPasswordController extends PageController
{
    public function __construct(
        private readonly PasswordResetService $passwords,
        private readonly AlertService $alert,
    ) {}

    public function create(): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/auth/Pages/ForgotPassword',
            title: 'Mot de passe oublié',
            subtitle: 'Recevez un lien par email pour en choisir un nouveau.',
        ));
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $this->passwords->sendLink($request->string('email')->value());

        // The same message in every case: it must not reveal which accounts exist.
        $this->alert->success((string) __('passwords.sent'));

        return to_route('auth.password.request');
    }
}
