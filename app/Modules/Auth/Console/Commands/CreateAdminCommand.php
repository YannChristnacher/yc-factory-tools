<?php

namespace App\Modules\Auth\Console\Commands;

use App\Modules\Auth\Dtos\CreateUserDto;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

// The password is never an argument: it would stay in the history of the terminal.
#[Signature('user:create-admin')]
#[Description('Crée un administrateur')]
class CreateAdminCommand extends Command
{
    public function handle(UserService $users): int
    {
        $data = new CreateUserDto(
            firstName: $this->askName('Prénom', 'first_name'),
            lastName: $this->askName('Nom', 'last_name'),
            email: $this->askEmail(),
            password: $this->askPassword(),
            role: UserRole::Admin,
        );

        try {
            $user = $users->create($data);
        } catch (ValidationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("L’administrateur {$user->full_name} a été créé.");

        return self::SUCCESS;
    }

    private function askName(string $label, string $field): string
    {
        return Str::trim(text(label: $label, validate: [$field => ['required', 'string', 'max:255']]));
    }

    private function askEmail(): string
    {
        return Str::trim(text(
            label: 'Adresse email',
            validate: fn (string $value): ?string => $this->validatePrompt(
                // Emails are stored in lowercase.
                Str::lower(Str::trim($value)),
                ['email' => ['required', 'email', 'max:255', 'unique:'.User::class.',email']],
            ),
        ));
    }

    private function askPassword(): string
    {
        $password = password(label: 'Mot de passe', validate: ['password' => ['required', Password::defaults()]]);

        password(
            label: 'Confirmation du mot de passe',
            validate: fn (string $value): string => Validator::make(
                ['password' => $password, 'password_confirmation' => $value],
                ['password' => 'confirmed'],
            )->errors()->first(),
        );

        return $password;
    }
}
