<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user and return an API token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'registration' => [__('Registration failed. Please try again.')],
            ]);
        }

        event(new Registered($user));

        $token = $user->createToken($validated['device_name'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'message' => __('Registration successful'),
        ], 201);
    }

    /**
     * Authenticate the user and return an API token.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('The provided credentials are incorrect.')],
            ]);
        }

        return response()->json([
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
            'message' => __('Login successful'),
        ]);
    }

    /**
     * Check if the current token is valid. Returns 200 if valid; 401 if missing or expired.
     */
    public function check(Request $request): JsonResponse
    {
        return response()->json(['valid' => true]);
    }

    /**
     * Send a password reset link if the provided email exists.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        Password::sendResetLink([
            'email' => $validated['email'],
        ]);

        return response()->json([
            'message' => __('If your email exists in our system, a password reset link has been sent.'),
        ]);
    }

    /**
     * Resend the email verification link for the authenticated user.
     */
    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => __('If your account requires verification, a new verification email has been sent.'),
        ]);
    }

    /**
     * Revoke the current access token (logout).
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => __('Logged out successfully'),
        ]);
    }
}
