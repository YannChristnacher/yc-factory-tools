<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Http\Controllers\PageController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class LoginController extends PageController
{
    public function __construct(private readonly AuthService $auth) {}

    public function create(): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/auth/Pages/Login',
            title: 'Connexion',
        ));
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->auth->login(
            email: $request->string('email')->value(),
            password: $request->string('password')->value(),
            remember: $request->boolean('remember'),
            ip: (string) $request->ip(),
        );

        // A session id known before the login must not give access to the account.
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('auth.login');
    }
}
