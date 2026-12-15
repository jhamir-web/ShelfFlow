<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\BorrowerAccountDeletionService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $oldPhotoPath = $user->profile_photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('avatar')) {
            $newPhotoPath = $request->file('avatar')->store('profile-photos', 'public');

            if (! $newPhotoPath) {
                throw new \RuntimeException('The profile photo could not be stored.');
            }

            $user->profile_photo_path = $newPhotoPath;
        } elseif ($request->boolean('remove_avatar')) {
            $user->profile_photo_path = null;
        }

        try {
            $user->save();
        } catch (\Throwable $exception) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath && $oldPhotoPath !== $user->profile_photo_path) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return to_route('profile.edit')->with('success', 'Profile information updated successfully.');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(Request $request, BorrowerAccountDeletionService $deletion): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isBorrower(), 403);

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $deletion->delete($user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'Your account has been successfully deleted.');
    }
}
