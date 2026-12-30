<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

test('explains validation errors in French', function (string $field, string $value, mixed $rule, string $message) {
    $errors = Validator::make([$field => $value], [$field => $rule])->errors();

    expect($errors->first($field))->toBe($message);
})->with([
    'required' => ['first_name', '', 'required', 'Le champ prénom est obligatoire.'],
    'email' => ['email', 'marie', 'email', 'Le champ adresse email doit être une adresse email valide.'],
    'short password' => ['password', 'abc', Password::min(8), 'Le champ mot de passe doit contenir au moins 8 caractères.'],
]);

test('translates every validation message of Laravel', function () {
    $keys = fn (string $path) => array_keys(Arr::dot(Arr::except(require $path, ['custom', 'attributes'])));

    expect($keys(lang_path('fr/validation.php')))
        ->toEqualCanonicalizing($keys(base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php')));
});
