<?php

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::prefix('v1')->middleware(['throttle:api', 'language.negotiate'])->group(function () {
    Route::post('/login', function (Request $request) {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);
        $user = User::where('email', $request->email)->first();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('The provided credentials are incorrect.')],
            ]);
        }

        return [
            'token' => $user->createToken($request->device_name)->plainTextToken,
            'message' => __('Login successful'),
        ];
    })->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'role:'.implode(',', RoleEnum::values())])->group(function () {
        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        // Account management endpoints
        Route::prefix('user/account')->group(function () {
            Route::delete('/', [\App\Http\Controllers\Api\V1\UserAccountController::class, 'destroy']);
            Route::get('/status', [\App\Http\Controllers\Api\V1\UserAccountController::class, 'status']);
        });
    });
});
