<?php

namespace App\Modules\Auth\Enums;

/**
 * Each case must exist in the roles table: add a migration with every new role.
 */
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Utilisateur',
            self::Admin => 'Administrateur',
        };
    }

    /**
     * A Nuxt UI color name.
     */
    public function color(): string
    {
        return match ($this) {
            self::User => 'neutral',
            self::Admin => 'primary',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $role): array => ['value' => $role->value, 'label' => $role->label()], self::cases());
    }
}
