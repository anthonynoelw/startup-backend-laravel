<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::post('/login', function (Request $request) {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);
        $user = User::where('email', $request->email)->first();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }
        return ['token' => $user->createToken($request->device_name)->plainTextToken];
    });  

    Route::middleware(['auth:sanctum', 'role:admin,editor,user'])->group(function () {
        Route::get('/user', function (Request $request) {
            return $request->user();
        });
    });
});

