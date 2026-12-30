<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Http\Resources\UserRowResource;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Core\Dtos\DataTableDto;
use App\Modules\Core\Dtos\DataTableFilterDto;
use App\Modules\Core\Services\DataTableService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Only reads the users: UserService is the one that changes them.
 */
class UserListService
{
    public function __construct(private readonly DataTableService $tables) {}

    /**
     * @return array<string, mixed>
     */
    public function list(Request $request): array
    {
        return $this->tables->paginate(User::query()->with('roles'), $this->table(), $request, UserRowResource::class);
    }

    private function table(): DataTableDto
    {
        return new DataTableDto(
            searchable: ['first_name', 'last_name', 'email'],
            sortable: [
                'name' => ['last_name', 'first_name'],
                'email' => ['email'],
                'last_login_at' => ['last_login_at'],
                'created_at' => ['created_at'],
            ],
            defaultSort: 'created_at',
            defaultDirection: 'desc',
            filters: [
                'role' => new DataTableFilterDto(
                    label: 'Rôle',
                    options: UserRole::options(),
                    apply: fn (Builder $query, string $role) => $query
                        ->whereHas('roles', fn (Builder $roles) => $roles->where('name', $role)),
                ),
            ],
        );
    }
}
