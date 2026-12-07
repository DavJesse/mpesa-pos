<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Serves the Vue 3 SPA shell. API and broadcasting routes are excluded.
|
*/

Route::get('/subscription-expired', function () {
    return view('subscription-expired');
})->name('subscription.expired');

Route::get('/{any?}', function () {
    return view('welcome');
})->where('any', '^(?!api|broadcasting).*$');
