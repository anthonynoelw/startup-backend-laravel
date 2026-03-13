<?php

use App\Enums\RoleEnum;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserAccountController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:api', 'language.negotiate'])->group(function () {
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:auth-attempts');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:auth-attempts');

    Route::get('/auth/check', [AuthController::class, 'check'])->middleware('auth:sanctum');

    Route::middleware(['auth:sanctum', 'role:'.implode(',', RoleEnum::values())])->group(function () {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

        Route::get('/user', fn (Request $request) => $request->user());

        // Account management endpoints
        Route::prefix('user/account')->group(function () {
            Route::delete('/', [UserAccountController::class, 'destroy']);
            Route::get('/status', [UserAccountController::class, 'status']);
        });
    });
});
