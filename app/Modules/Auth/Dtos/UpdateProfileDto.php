<?php

namespace App\Modules\Auth\Dtos;

final readonly class UpdateProfileDto
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
    ) {}
}
