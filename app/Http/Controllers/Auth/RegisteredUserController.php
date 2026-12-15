<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $profilePhotoPath = null;

        if ($request->hasFile('avatar')) {
            $profilePhotoPath = $request->file('avatar')->store('profile-photos', 'public');

            if (! $profilePhotoPath) {
                throw new \RuntimeException('The profile photo could not be stored.');
            }
        }

        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        $user->role = User::ROLE_BORROWER;
        $user->profile_photo_path = $profilePhotoPath;

        try {
            $user->save();
        } catch (\Throwable $exception) {
            if ($profilePhotoPath) {
                Storage::disk('public')->delete($profilePhotoPath);
            }

            throw $exception;
        }

        $notifications->notifyAdmins(
            Notification::TYPE_ADMIN_REGISTRATION,
            'New borrower registered',
            "{$user->name} ({$user->email}) created a borrower account.",
            "registration:{$user->id}"
        );

        event(new Registered($user));

        Auth::login($user);

        return to_route('dashboard')->with('success', 'Your account was created successfully.');
    }
}
