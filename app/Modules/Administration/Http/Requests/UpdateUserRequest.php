<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Auth\Dtos\UpdateProfileDto;
use App\Modules\Auth\Dtos\UpdateUserDto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends UserRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('user'));
    }

    /**
     * An empty password keeps the current one.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountRules(),
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function toDto(): UpdateUserDto
    {
        return new UpdateUserDto(
            profile: new UpdateProfileDto(
                firstName: $this->string('first_name')->value(),
                lastName: $this->string('last_name')->value(),
                email: $this->string('email')->value(),
            ),
            role: $this->role(),
            password: $this->filled('password') ? $this->string('password')->value() : null,
        );
    }
}
