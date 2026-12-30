<?php

namespace App\Modules\Administration\Http\Resources;

use App\Modules\Auth\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors the EditedUser interface in resources/js/modules/administration/Types/user.type.ts.
 *
 * @mixin User
 */
class UserFormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'role' => $this->currentRole()->value ?? '',
        ];
    }
}
