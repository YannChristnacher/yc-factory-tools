<?php

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator;

// Required for every page, even if the authentication layout does not display them.
Breadcrumbs::for('auth.login', fn (Generator $trail) => $trail
    ->push('Connexion', route('auth.login')));

Breadcrumbs::for('auth.password.request', fn (Generator $trail) => $trail
    ->push('Mot de passe oublié', route('auth.password.request')));

Breadcrumbs::for('auth.password.reset', fn (Generator $trail, string $token) => $trail
    ->push('Nouveau mot de passe', route('auth.password.reset', $token)));

Breadcrumbs::for('auth.profile.edit', fn (Generator $trail) => $trail
    ->parent('home')
    ->push('Profil', route('auth.profile.edit')));
