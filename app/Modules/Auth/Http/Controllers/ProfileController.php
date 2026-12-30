<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Http\Requests\UpdateProfileRequest;
use App\Modules\Auth\Http\Resources\ProfileResource;
use App\Modules\Auth\Services\UserService;
use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Http\Controllers\PageController;
use App\Modules\Core\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ProfileController extends PageController
{
    public function __construct(
        private readonly UserService $users,
        private readonly AlertService $alert,
    ) {}

    public function edit(Request $request): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/auth/Pages/Profile',
            title: 'Profil',
            props: [
                'profile' => $request->user()->toResource(ProfileResource::class)->resolve($request),
            ],
        ));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->users->updateProfile($request->user(), $request->toDto());

        $this->alert->success('Votre profil a été modifié.');

        return to_route('auth.profile.edit');
    }
}
