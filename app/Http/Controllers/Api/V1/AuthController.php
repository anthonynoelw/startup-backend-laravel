<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Authenticate the user and return an API token.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $normalizedEmail = strtolower(trim($validated['email']));
        $user = User::where('email', $normalizedEmail)->first();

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
