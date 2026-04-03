<?php

namespace App\Http\Requests\Web\Auth;

use App\Enums\ApiErrorCodeEnum;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest as BaseEmailVerificationRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class EmailVerificationRequest extends BaseEmailVerificationRequest
{
    /**
     * Get the user that should be verified based on the signed route parameters.
     */
    public function user($guard = null): ?User
    {
        $id = $this->route('id');

        if (! is_string($id) && ! is_numeric($id)) {
            return null;
        }

        return User::query()->find($id);
    }

    /**
     * Determine if the request has a valid id + hash for the user.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return hash_equals((string) $user->getKey(), (string) $this->route('id'))
            && hash_equals(sha1($user->getEmailForVerification()), (string) $this->route('hash'));
    }

    /**
     * Handle a failed authorization attempt.
     *
     * For an invalid or expired verification link, return the same invalid screen
     * UX for browser requests, and a generic JSON error for API clients.
     */
    protected function failedAuthorization(): void
    {
        $invalidMessage = __('The verification link is invalid or has expired.');

        if ($this->expectsJson()) {
            throw new HttpResponseException(
                response()->json([
                    'message' => $invalidMessage,
                    'code' => ApiErrorCodeEnum::INVALID_VERIFICATION_LINK->value,
                ], 403)
            );
        }

        throw new HttpResponseException(
            response()->view('auth.verify-email-invalid')
        );
    }
}
