<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Auth\Dtos\CreateUserDto;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends UserRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', User::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountRules(),
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function toDto(): CreateUserDto
    {
        return new CreateUserDto(
            firstName: $this->string('first_name')->value(),
            lastName: $this->string('last_name')->value(),
            email: $this->string('email')->value(),
            password: $this->string('password')->value(),
            role: $this->role(),
        );
    }
}
