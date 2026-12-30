<?php

use App\Modules\Auth\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

test('creates one account per role and ten test users, even when run twice', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $users = User::query()->get()->keyBy('email');

    expect($users)->toHaveCount(12)
        ->and($users['user@example.com']->getRoleNames()->all())->toBe(['user'])
        ->and($users['admin@example.com']->getRoleNames()->all())->toBe(['admin'])
        ->and(Hash::check('password', $users['admin@example.com']->password))->toBeTrue();

    foreach (range(1, 10) as $number) {
        $user = $users["user{$number}@example.com"];

        expect($user->getRoleNames()->all())->toBe(['user'])
            ->and(Hash::check('password', $user->password))->toBeTrue();
    }
});

test('creates no account in production', function (string $seeder) {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->assertSuccessful()->run();

    expect(User::query()->count())->toBe(0);
})->with([DatabaseSeeder::class, UserSeeder::class]);
