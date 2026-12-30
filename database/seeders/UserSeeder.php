<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\User;
use Illuminate\Database\Seeder;

/**
 * Test users, with the public password of the factory.
 */
class UserSeeder extends Seeder
{
    private const int COUNT = 10;

    public function run(): void
    {
        // Also checked here: this seeder can be run alone.
        if (app()->isProduction()) {
            return;
        }

        foreach (range(1, self::COUNT) as $number) {
            $email = "user{$number}@example.com";

            if (User::query()->where('email', $email)->doesntExist()) {
                User::factory()->create(['email' => $email]);
            }
        }
    }
}
