<?php

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator;

Breadcrumbs::for('home', fn (Generator $trail) => $trail
    ->push('Accueil', route('home')));
