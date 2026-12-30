<?php

use App\Modules\_Example\Http\Controllers\TaskController;
use App\Modules\_Example\Http\Middlewares\HideInProduction;
use Illuminate\Support\Facades\Route;

Route::middleware(HideInProduction::class)
    ->prefix('example')
    ->name('example.')
    ->group(function (): void {
        Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
    });
