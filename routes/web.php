<?php

use App\Modules\Core\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

foreach (glob(__DIR__.'/web/*.php') ?: [] as $routes) {
    require $routes;
}
