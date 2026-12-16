<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\RegistrationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationVerificationController extends Controller
{
    public function show(Request $request, RegistrationOtpService $otp): Response|RedirectResponse
    {
        $pending = $this->pendingFromSession($request);

        if (! $pending) {
            return to_route('register')->with('error', 'Your registration session has expired. Please start again.');
        }

        return Inertia::render('auth/VerifyRegistration', [
            'email' => $this->maskEmail($pending->email),
            'resendAvailableAt' => $otp->resendAvailableAt($pending),
        ]);
    }

    public function verify(Request $request, RegistrationOtpService $otp, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'string', 'digits:6'],
        ]);
        $pendingId = $request->session()->get(RegistrationOtpService::SESSION_KEY);

        if (! is_numeric($pendingId)) {
            return to_route('register')->with('error', 'Your registration session has expired. Please start again.');
        }

        $result = $otp->verify((int) $pendingId, $validated['otp']);

        if (! $result instanceof User) {
            throw ValidationException::withMessages(['otp' => $result]);
        }

        $request->session()->forget(RegistrationOtpService::SESSION_KEY);
        Auth::login($result);
        $request->session()->regenerate();
        $result->forceFill(['last_activity_at' => now()])->saveQuietly();

        $notifications->notifyAdmins(
            Notification::TYPE_ADMIN_REGISTRATION,
            'New borrower registered',
            "{$result->name} ({$result->email}) created a borrower account.",
            "registration:{$result->id}"
        );

        return redirect()->intended(route('dashboard', absolute: false))
            ->with('success', 'Your email is verified and you are now logged in.');
    }

    public function resend(Request $request, RegistrationOtpService $otp): RedirectResponse
    {
        $pendingId = $request->session()->get(RegistrationOtpService::SESSION_KEY);

        if (! is_numeric($pendingId)) {
            return to_route('register')->with('error', 'Your registration session has expired. Please start again.');
        }

        $otp->resend((int) $pendingId);

        return to_route('registration.verify.show')->with('success', 'A new verification code has been sent.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $pendingId = $request->session()->get(RegistrationOtpService::SESSION_KEY);

        if (is_numeric($pendingId)) {
            PendingRegistration::query()->whereKey((int) $pendingId)->first()?->delete();
        }

        $request->session()->forget(RegistrationOtpService::SESSION_KEY);

        return to_route('register')->with('info', 'You can start a new registration whenever you are ready.');
    }

    private function pendingFromSession(Request $request): ?PendingRegistration
    {
        $pendingId = $request->session()->get(RegistrationOtpService::SESSION_KEY);

        if (! is_numeric($pendingId)) {
            return null;
        }

        $pending = PendingRegistration::query()->find((int) $pendingId);

        if (! $pending) {
            $request->session()->forget(RegistrationOtpService::SESSION_KEY);
        }

        return $pending;
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, 1);

        return $visible.str_repeat('*', max(3, mb_strlen($local) - 1)).'@'.$domain;
    }
}
