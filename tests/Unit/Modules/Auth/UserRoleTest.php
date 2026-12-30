<?php

use App\Modules\Auth\Enums\UserRole;

test('has a French label and a color', function (UserRole $role, string $label, string $color) {
    expect($role->label())->toBe($label)
        ->and($role->color())->toBe($color);
})->with([
    'user' => [UserRole::User, 'Utilisateur', 'neutral'],
    'admin' => [UserRole::Admin, 'Administrateur', 'primary'],
]);
