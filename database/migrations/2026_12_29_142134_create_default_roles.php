<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    // Not read from the enum: a migration must keep the same result when the enum changes.
    private const array ROLES = ['user', 'admin'];

    public function up(): void
    {
        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    public function down(): void
    {
        Role::query()->whereIn('name', self::ROLES)->where('guard_name', 'web')->delete();
    }
};
