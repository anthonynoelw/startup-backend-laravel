<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\AccountDeletedNotification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class UserAccountController extends Controller
{
    /**
     * Whether the authenticated user's email is verified (for app boot; callable before verified-only routes).
     */
    public function emailVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        }

        return response()->json([
            'email_verified' => $user->hasVerifiedEmail(),
            'email_verified_at' => $user->hasVerifiedEmail() ? $user->email_verified_at?->toIso8601String() : null,
        ]);
    }

    /**
     * Delete the authenticated user's account (soft delete).
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        }

        $retentionDays = config('app.prune.soft_deleted_after_days', 30);
        $restoreDeadline = now()->addDays($retentionDays)->toFormattedDateString();

        // Soft delete the user
        $user->delete();

        // Send confirmation email
        Mail::to($user->email)->send(
            new AccountDeletedNotification($user, $restoreDeadline)
        );

        // Revoke all tokens
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Your account has been deleted successfully.',
            'restore_deadline' => $restoreDeadline,
            'retention_days' => $retentionDays,
            'deleted_at' => $user->deleted_at?->toIso8601String(),
        ]);
    }

    /**
     * Get the deletion status of the authenticated user's account.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        }

        // Check if user is soft-deleted
        $isDeleted = $user->trashed();

        if (! $isDeleted) {
            return response()->json([
                'status' => 'active',
                'message' => 'Your account is active.',
            ]);
        }

        $retentionDays = config('app.prune.soft_deleted_after_days', 30);
        $deletedAt = $user->deleted_at;
        $permanentDeletionDate = $deletedAt?->copy()->addDays($retentionDays);
        $daysRemaining = now()->diffInDays($permanentDeletionDate, false);

        return response()->json([
            'status' => 'deleted',
            'message' => 'Your account is scheduled for permanent deletion.',
            'deleted_at' => $deletedAt?->toIso8601String(),
            'permanent_deletion_date' => $permanentDeletionDate?->toIso8601String(),
            'days_remaining' => max(0, (int) $daysRemaining),
            'can_restore' => $daysRemaining > 0,
        ]);
    }
}
