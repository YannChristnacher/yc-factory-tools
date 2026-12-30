<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Auth\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What the creation and the modification of a user have in common.
 */
abstract class UserRequest extends FormRequest
{
    /**
     * UserService checks that the email is unique.
     *
     * @return array<string, list<mixed>>
     */
    protected function accountRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }

    protected function role(): UserRole
    {
        return UserRole::from($this->string('role')->value());
    }
}
