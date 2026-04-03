<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Auth\EmailVerificationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class EmailVerificationController extends Controller
{
    /**
     * Verify a user's email address from a signed link.
     */
    public function verify(EmailVerificationRequest $request): JsonResponse|View
    {
        $successMessage = __('If your account requires verification, your email has been verified.');

        $request->fulfill();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
            ]);
        }

        return view('auth.verify-email-success');
    }
}
