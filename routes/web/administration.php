<?php

use App\Modules\Administration\Http\Controllers\UserController;
use App\Modules\Administration\Http\Middlewares\RequireAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireAdmin::class)
    ->prefix('administration')
    ->name('administration.')
    ->group(function (): void {
        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    });
