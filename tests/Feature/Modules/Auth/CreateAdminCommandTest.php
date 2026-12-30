<?php

use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

test('creates an admin', function () {
    $this->artisan('user:create-admin')
        ->expectsQuestion('Prénom', 'Marie')
        ->expectsQuestion('Nom', 'Curie')
        ->expectsQuestion('Adresse email', 'marie@example.com')
        ->expectsQuestion('Mot de passe', 'a-secret-password')
        ->expectsQuestion('Confirmation du mot de passe', 'a-secret-password')
        ->expectsOutputToContain('L’administrateur Marie Curie a été créé.')
        ->assertSuccessful();

    $admin = User::query()->sole();
    expect($admin->email)->toBe('marie@example.com')
        ->and(Hash::check('a-secret-password', $admin->password))->toBeTrue()
        ->and($admin->getRoleNames()->all())->toBe(['admin']);
});

test('refuses an invalid answer and creates nothing', function (array $answers, string $error) {
    $command = $this->artisan('user:create-admin');
    foreach ($answers as $question => $answer) {
        $command->expectsQuestion($question, $answer);
    }
    $command->expectsOutputToContain($error)->assertFailed()->run();

    expect(User::query()->count())->toBe(0);
})->with([
    'first name' => [['Prénom' => ' '], 'Le champ prénom est obligatoire.'],
    'last name' => [['Prénom' => 'Marie', 'Nom' => ''], 'Le champ nom est obligatoire.'],
    'no email' => [['Prénom' => 'Marie', 'Nom' => 'Curie', 'Adresse email' => ''], 'Le champ adresse email est obligatoire.'],
    'invalid email' => [['Prénom' => 'Marie', 'Nom' => 'Curie', 'Adresse email' => 'marie'], 'Le champ adresse email doit être une adresse email valide.'],
    'no password' => [
        ['Prénom' => 'Marie', 'Nom' => 'Curie', 'Adresse email' => 'marie@example.com', 'Mot de passe' => ''],
        'Le champ mot de passe est obligatoire.',
    ],
    'weak password' => [
        ['Prénom' => 'Marie', 'Nom' => 'Curie', 'Adresse email' => 'marie@example.com', 'Mot de passe' => 'abc'],
        'Le champ mot de passe doit contenir au moins 8 caractères.',
    ],
    'wrong confirmation' => [
        [
            'Prénom' => 'Marie', 'Nom' => 'Curie', 'Adresse email' => 'marie@example.com',
            'Mot de passe' => 'a-secret-password', 'Confirmation du mot de passe' => 'another-password',
        ],
        'La confirmation du champ mot de passe ne correspond pas.',
    ],
]);

test('refuses an email already used, whatever its case', function (string $email) {
    $user = User::factory()->create(['email' => 'marie@example.com']);

    $this->artisan('user:create-admin')
        ->expectsQuestion('Prénom', 'Marie')
        ->expectsQuestion('Nom', 'Curie')
        ->expectsQuestion('Adresse email', $email)
        ->expectsOutputToContain('La valeur du champ adresse email est déjà utilisée.')
        ->assertFailed()
        ->run();

    expect(User::query()->count())->toBe(1)
        ->and($user->refresh()->getRoleNames()->all())->toBe(['user']);
})->with(['marie@example.com', 'MARIE@example.com']);

test('never takes the password from the command line', function () {
    $definition = Artisan::all()['user:create-admin']->getNativeDefinition();

    expect($definition->getArguments())->toBeEmpty()
        ->and($definition->getOptions())->toBeEmpty();
});
