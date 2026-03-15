<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RestoreAccountController extends Controller
{
    /**
     * Show the restore account form (for use from email link).
     */
    public function show(): View
    {
        return view('account.restore');
    }

    /**
     * Restore a soft-deleted account (form submission).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::onlyTrashed()
            ->where('email', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('The provided credentials are incorrect.')],
                'password' => [__('The provided credentials are incorrect.')],
            ]);
        }

        $user->restore();

        return redirect()->route('account.restore')
            ->with('status', 'restored');
    }
}
