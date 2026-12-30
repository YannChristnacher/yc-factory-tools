<?php

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create([
        'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com', 'created_at' => '2026-01-01 08:00:00',
    ]);
    $this->user = User::factory()->create([
        'first_name' => 'Marie', 'last_name' => 'Curie', 'email' => 'marie@example.com', 'created_at' => '2026-02-01 08:00:00',
    ]);
    $this->user->forceFill(['last_login_at' => '2026-03-01 09:30:00'])->save();
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function listedEmails(array $query): array
{
    $table = test()->get(route('administration.users.index', $query))->assertOk()->inertiaProps('users');

    return array_column($table['rows'], 'email');
}

test('displays the users, the most recent first', function () {
    $this->get('/administration/users')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/administration/Pages/Users/Index')
            ->where('page.title', 'Utilisateurs')
            ->where('page.breadcrumbs', [
                ['label' => 'Accueil', 'to' => '/'],
                ['label' => 'Administration'],
                ['label' => 'Utilisateurs'],
            ])
            ->where('users.rows', [
                [
                    'id' => $this->user->id,
                    'name' => 'Marie Curie',
                    'email' => 'marie@example.com',
                    'role' => ['label' => 'Utilisateur', 'color' => 'neutral'],
                    'last_login_at' => '2026-03-01T09:30:00.000000Z',
                    'created_at' => '2026-02-01T08:00:00.000000Z',
                    'can' => ['update' => true, 'delete' => true],
                ],
                [
                    'id' => $this->admin->id,
                    'name' => 'Ada Lovelace',
                    'email' => 'ada@example.com',
                    'role' => ['label' => 'Administrateur', 'color' => 'primary'],
                    'last_login_at' => null,
                    'created_at' => '2026-01-01T08:00:00.000000Z',
                    // An admin changes their own account from the profile.
                    'can' => ['update' => false, 'delete' => false],
                ],
            ]));
});

test('searches by name and email', function (string $search, array $expected) {
    expect(listedEmails(['search' => $search]))->toBe($expected);
})->with([
    'full name' => ['marie curie', ['marie@example.com']],
    'email' => ['ADA@', ['ada@example.com']],
    'no result' => ['nobody', []],
]);

test('filters by role, and combines it with the search', function () {
    expect(listedEmails(['filters' => ['role' => 'admin']]))->toBe(['ada@example.com'])
        ->and(listedEmails(['filters' => ['role' => 'user']]))->toBe(['marie@example.com'])
        ->and(listedEmails(['filters' => ['role' => 'admin'], 'search' => 'marie']))->toBe([])
        ->and(listedEmails(['filters' => ['role' => 'unknown']]))->toHaveCount(2);
});

test('sorts by name, email, last login and creation date', function (string $sort, array $ascending) {
    expect(listedEmails(['sort' => $sort, 'direction' => 'asc']))->toBe($ascending)
        ->and(listedEmails(['sort' => $sort, 'direction' => 'desc']))->toBe(array_reverse($ascending));
})->with([
    ['name', ['marie@example.com', 'ada@example.com']],
    ['email', ['ada@example.com', 'marie@example.com']],
    ['last_login_at', ['ada@example.com', 'marie@example.com']],
    ['created_at', ['ada@example.com', 'marie@example.com']],
]);

test('keeps the search on the next page', function () {
    User::factory()->count(11)->create(['last_name' => 'Same']);

    expect(listedEmails(['search' => 'same', 'page' => 2]))->toHaveCount(1);
});

test('does not load the role of each user separately', function () {
    User::factory()->count(5)->create();
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        listedEmails([]);

        return count(DB::getQueryLog());
    };

    // The first call also loads the role of the admin, kept for the next ones.
    $count();
    $before = $count();
    User::factory()->count(3)->create();

    expect($count())->toBe($before);
});
