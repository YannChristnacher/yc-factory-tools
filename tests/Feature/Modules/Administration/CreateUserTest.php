<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $data
 */
function storeUser(array $data = []): TestResponse
{
    return test()->from(route('administration.users.create'))->post(route('administration.users.store'), [
        'first_name' => 'Marie',
        'last_name' => 'Curie',
        'email' => 'marie@example.com',
        'role' => 'user',
        'password' => 'a-secret-password',
        'password_confirmation' => 'a-secret-password',
        ...$data,
    ]);
}

test('displays the form with the roles', function () {
    $this->get('/administration/users/create')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/administration/Pages/Users/Create')
            ->where('page.title', 'Nouvel utilisateur')
            ->where('page.breadcrumbs.2', ['label' => 'Utilisateurs', 'to' => '/administration/users'])
            ->where('page.breadcrumbs.3', ['label' => 'Nouvel utilisateur'])
            ->where('defaultRole', 'user')
            ->where('roles', [
                ['value' => 'user', 'label' => 'Utilisateur'],
                ['value' => 'admin', 'label' => 'Administrateur'],
            ]));
});

test('creates a user with the chosen role', function (UserRole $role) {
    storeUser(['role' => $role->value])->assertRedirect(route('administration.users.index'));

    $user = User::query()->where('email', 'marie@example.com')->sole();
    expect($user->full_name)->toBe('Marie Curie')
        ->and($user->getRoleNames()->all())->toBe([$role->value]);
    $this->get(route('administration.users.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->hasFlash('alert', ['color' => 'success', 'text' => 'L’utilisateur Marie Curie a été créé.']));
})->with(UserRole::cases());

test('lets the new user log in', function () {
    storeUser();
    $this->flushSession();
    Auth::forgetGuards();

    $this->post(route('auth.login.store'), ['email' => 'marie@example.com', 'password' => 'a-secret-password'])
        ->assertRedirect(route('home'));

    expect(Auth::user()->email)->toBe('marie@example.com');
});

test('refuses invalid values', function (array $data, string $field, string $message) {
    storeUser($data)
        ->assertRedirect(route('administration.users.create'))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseCount('users', 1);
})->with([
    'no first name' => [['first_name' => ''], 'first_name', 'Le champ prénom est obligatoire.'],
    'no last name' => [['last_name' => ''], 'last_name', 'Le champ nom est obligatoire.'],
    'long name' => [['last_name' => str_repeat('a', 256)], 'last_name', 'Le champ nom ne doit pas contenir plus de 255 caractères.'],
    'no email' => [['email' => ''], 'email', 'Le champ adresse email est obligatoire.'],
    'invalid email' => [['email' => 'marie'], 'email', 'Le champ adresse email doit être une adresse email valide.'],
    'used email' => [['email' => 'Admin@Example.com'], 'email', 'La valeur du champ adresse email est déjà utilisée.'],
    'no role' => [['role' => ''], 'role', 'Le champ rôle est obligatoire.'],
    'unknown role' => [['role' => 'owner'], 'role', 'La valeur du champ rôle est invalide.'],
    'no password' => [['password' => ''], 'password', 'Le champ mot de passe est obligatoire.'],
    'other confirmation' => [['password_confirmation' => 'other'], 'password', 'La confirmation du champ mot de passe ne correspond pas.'],
]);

test('refuses a weak password', function () {
    Password::defaults(fn () => Password::min(20));

    storeUser()->assertSessionHasErrors('password');

    $this->assertDatabaseCount('users', 1);
});

test('is reserved to admins', function (bool $loggedIn) {
    $loggedIn ? $this->actingAs(User::factory()->create()) : Auth::logout();
    $expect = fn (TestResponse $response) => $loggedIn
        ? $response->assertForbidden()
        : $response->assertRedirect(route('auth.login'));
    $count = User::query()->count();

    $expect($this->get(route('administration.users.create')));
    $expect(storeUser());

    $this->assertDatabaseCount('users', $count);
})->with(['guest' => false, 'user' => true]);
