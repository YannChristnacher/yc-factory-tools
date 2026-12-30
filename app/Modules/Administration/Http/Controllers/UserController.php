<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Modules\Administration\Http\Requests\StoreUserRequest;
use App\Modules\Administration\Http\Requests\UpdateUserRequest;
use App\Modules\Administration\Http\Resources\UserFormResource;
use App\Modules\Administration\Services\UserListService;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserService;
use App\Modules\Core\Dtos\PageDto;
use App\Modules\Core\Http\Controllers\PageController;
use App\Modules\Core\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

class UserController extends PageController
{
    public function __construct(
        private readonly UserListService $list,
        private readonly UserService $users,
        private readonly AlertService $alert,
    ) {}

    public function index(Request $request): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/administration/Pages/Users/Index',
            title: 'Utilisateurs',
            props: ['users' => $this->list->list($request)],
        ));
    }

    public function create(): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/administration/Pages/Users/Create',
            title: 'Nouvel utilisateur',
            props: [
                'roles' => UserRole::options(),
                'defaultRole' => UserRole::User->value,
            ],
        ));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->toDto());

        $this->alert->success("L’utilisateur {$user->full_name} a été créé.");

        return to_route('administration.users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('update', $user);

        return $this->renderPage(new PageDto(
            component: 'modules/administration/Pages/Users/Edit',
            title: "Modifier {$user->full_name}",
            props: [
                'user' => $user->toResource(UserFormResource::class)->resolve($request),
                'roles' => UserRole::options(),
            ],
        ));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->toDto());

        $this->alert->success("L’utilisateur {$user->full_name} a été modifié.");

        return to_route('administration.users.index');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->users->delete($user);

        $this->alert->success("L’utilisateur {$user->full_name} a été supprimé.");

        // Keeps the search, the filter and the sort, which are in the URL.
        return back(fallback: route('administration.users.index'));
    }
}
