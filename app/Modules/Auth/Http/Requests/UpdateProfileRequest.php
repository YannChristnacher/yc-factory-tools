<?php

namespace App\Modules\Auth\Http\Requests;

use App\Modules\Auth\Dtos\UpdateProfileDto;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * UserService checks that the email is unique.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    public function toDto(): UpdateProfileDto
    {
        return new UpdateProfileDto(
            firstName: $this->string('first_name')->value(),
            lastName: $this->string('last_name')->value(),
            email: $this->string('email')->value(),
        );
    }
}
