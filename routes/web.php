<?php

use Illuminate\Support\Facades\Route;

Route::middleware('throttle:web')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    // used in tests
    Route::middleware(['auth', 'role:admin'])->get('/admin-only', fn () => response('OK', 200));
});
