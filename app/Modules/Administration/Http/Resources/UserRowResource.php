<?php

namespace App\Modules\Administration\Http\Resources;

use App\Modules\Auth\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * Mirrors the UserRow interface in resources/js/modules/administration/Types/user.type.ts.
 *
 * @mixin User
 */
class UserRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->currentRole();

        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'email' => $this->email,
            'role' => $role === null ? null : ['label' => $role->label(), 'color' => $role->color()],
            'last_login_at' => $this->last_login_at?->toJSON(),
            'created_at' => $this->created_at?->toJSON(),
            'can' => [
                'update' => Gate::allows('update', $this->resource),
                'delete' => Gate::allows('delete', $this->resource),
            ],
        ];
    }
}
