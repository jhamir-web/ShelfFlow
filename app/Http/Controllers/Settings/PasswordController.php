<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    /**
     * Show the user's password settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Password', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's password.
     */
    public function update(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();

        if (Hash::check($validated['password'], $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => 'The new password must be different from your current password.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $notifications) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'must_change_password' => false,
            ])->save();

            if ($user->isBorrower()) {
                $notifications->notify(
                    $user,
                    Notification::TYPE_SECURITY_PASSWORD_CHANGED,
                    'Password changed',
                    'Your account password was successfully changed.'
                );
            }
        });

        Auth::logoutOtherDevices($validated['password']);

        return back()->with('success', 'Password updated successfully.');
    }
}
