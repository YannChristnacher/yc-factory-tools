<?php

namespace App\Modules\Auth\Dtos;

use App\Modules\Auth\Enums\UserRole;
use SensitiveParameter;

final readonly class UpdateUserDto
{
    /**
     * @param  string|null  $password  Null to keep the current one.
     */
    public function __construct(
        public UpdateProfileDto $profile,
        public UserRole $role,
        #[SensitiveParameter] public ?string $password = null,
    ) {}
}
