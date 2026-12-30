<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create([
        'first_name' => 'Marie',
        'last_name' => 'Curie',
        'email' => 'marie@example.com',
        'password' => 'a-secret-password',
    ]);
});

/**
 * @param  array<string, mixed>  $data
 */
function updateProfile(array $data = []): TestResponse
{
    return test()->actingAs(test()->user)->put(route('auth.profile.update'), [
        'first_name' => 'Marie',
        'last_name' => 'Curie',
        'email' => 'marie@example.com',
        ...$data,
    ]);
}

test('displays the profile of the user, whatever their role', function (UserRole $role) {
    app(UserService::class)->changeRole($this->user, $role);

    $this->actingAs($this->user)->get('/profile')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/auth/Pages/Profile')
            ->where('page.title', 'Profil')
            ->where('profile', [
                'first_name' => 'Marie',
                'last_name' => 'Curie',
                'email' => 'marie@example.com',
            ]));
})->with(UserRole::cases());

test('changes the profile, then displays it with a message', function () {
    updateProfile(['first_name' => 'Pierre', 'last_name' => 'Martin', 'email' => 'pierre@example.com'])
        ->assertRedirect(route('auth.profile.edit'));

    $this->get(route('auth.profile.edit'))->assertInertia(fn (AssertableInertia $page) => $page
        ->hasFlash('alert', ['color' => 'success', 'text' => 'Votre profil a été modifié.'])
        ->where('auth.user.name', 'Pierre Martin')
        ->where('profile.email', 'pierre@example.com'));
});

test('uses the new email to log in, and no longer the old one', function () {
    updateProfile(['email' => 'New@Example.com'])->assertSessionHasNoErrors();
    Auth::forgetGuards();
    $this->flushSession();

    $this->post(route('auth.login.store'), ['email' => 'marie@example.com', 'password' => 'a-secret-password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('auth.login.store'), ['email' => 'new@example.com', 'password' => 'a-secret-password'])
        ->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($this->user);
});

test('refuses invalid data', function (array $data, string $field, string $message) {
    updateProfile(['first_name' => 'Pierre', ...$data])->assertSessionHasErrors([$field => $message]);

    expect($this->user->refresh()->only(['first_name', 'last_name', 'email']))
        ->toBe(['first_name' => 'Marie', 'last_name' => 'Curie', 'email' => 'marie@example.com']);
})->with([
    'no first name' => [['first_name' => ''], 'first_name', 'Le champ prénom est obligatoire.'],
    'no last name' => [['last_name' => ''], 'last_name', 'Le champ nom est obligatoire.'],
    'no email' => [['email' => ''], 'email', 'Le champ adresse email est obligatoire.'],
    'long first name' => [['first_name' => str_repeat('a', 256)], 'first_name', 'Le champ prénom ne doit pas contenir plus de 255 caractères.'],
    'long last name' => [['last_name' => str_repeat('a', 256)], 'last_name', 'Le champ nom ne doit pas contenir plus de 255 caractères.'],
    'long email' => [['email' => str_repeat('a', 250).'@example.com'], 'email', 'Le champ adresse email ne doit pas contenir plus de 255 caractères.'],
    'malformed email' => [['email' => 'marie'], 'email', 'Le champ adresse email doit être une adresse email valide.'],
]);

test('refuses the email of another account, whatever its case', function (string $email) {
    User::factory()->create(['email' => 'taken@example.com']);

    updateProfile(['first_name' => 'Pierre', 'email' => $email])
        ->assertSessionHasErrors(['email' => 'La valeur du champ adresse email est déjà utilisée.']);

    expect($this->user->refresh()->email)->toBe('marie@example.com')
        ->and($this->user->first_name)->toBe('Marie');
})->with(['taken@example.com', 'Taken@Example.com']);

test('accepts the current email, whatever its case', function () {
    updateProfile(['first_name' => 'Pierre', 'email' => 'Marie@Example.com'])->assertSessionHasNoErrors();

    expect($this->user->refresh()->first_name)->toBe('Pierre')
        ->and($this->user->email)->toBe('marie@example.com');
});

test('sends a guest to the login', function () {
    $this->get(route('auth.profile.edit'))->assertRedirect(route('auth.login'));
    $this->put(route('auth.profile.update'), ['first_name' => 'Pierre', 'last_name' => 'Martin', 'email' => 'pierre@example.com'])
        ->assertRedirect(route('auth.login'));

    expect($this->user->refresh()->first_name)->toBe('Marie');
});

test('ignores any other data', function () {
    $other = User::factory()->create(['first_name' => 'Paul']);

    updateProfile([
        'id' => $other->id, 'user_id' => $other->id, 'first_name' => 'Pierre',
        'role' => 'admin', 'roles' => ['admin'], 'password' => 'the-new-password',
    ])->assertSessionHasNoErrors();

    $user = User::query()->findOrFail($this->user->id);
    expect($other->refresh()->first_name)->toBe('Paul')
        ->and($user->first_name)->toBe('Pierre')
        ->and($user->hasRole(UserRole::Admin))->toBeFalse()
        ->and(Hash::check('a-secret-password', $user->password))->toBeTrue();
});

test('disables a pending password link when the email changes', function () {
    $token = Password::createToken($this->user);

    // Even if the account takes its old address back.
    updateProfile(['email' => 'new@example.com'])->assertSessionHasNoErrors();
    updateProfile(['email' => 'marie@example.com'])->assertSessionHasNoErrors();

    expect(Password::tokenExists($this->user->refresh(), $token))->toBeFalse();
});

test('keeps a pending password link when the email does not change', function () {
    $token = Password::createToken($this->user);

    updateProfile(['first_name' => 'Pierre', 'email' => 'Marie@Example.com'])->assertSessionHasNoErrors();

    expect(Password::tokenExists($this->user->refresh(), $token))->toBeTrue();
});
