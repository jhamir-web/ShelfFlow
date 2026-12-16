<?php

namespace App\Services;

use App\Mail\RegistrationOtpMail;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class RegistrationOtpService
{
    public const SESSION_KEY = 'pending_registration_id';

    public function begin(array $data): PendingRegistration
    {
        $this->ensureOtpMailIsNotLogged('email');

        $profilePhotoPath = null;
        $expiredPhotoPath = null;

        try {
            $pending = DB::transaction(function () use ($data, &$profilePhotoPath, &$expiredPhotoPath) {
                $existing = PendingRegistration::query()
                    ->where('email', $data['email'])
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->otp_expires_at->isFuture()) {
                    throw ValidationException::withMessages([
                        'email' => 'A registration verification is already in progress for this email. Please use that session or try again later.',
                    ]);
                }

                if ($existing) {
                    $expiredPhotoPath = $existing->profile_photo_path;
                    DB::table('pending_registrations')->where('id', $existing->id)->delete();
                }

                if (User::query()->where('email', $data['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => 'This email address is already registered.',
                    ]);
                }

                if (isset($data['avatar'])) {
                    $profilePhotoPath = $data['avatar']->store('pending-profile-photos', 'public');

                    if (! $profilePhotoPath) {
                        throw new \RuntimeException('The profile photo could not be stored.');
                    }
                }

                $otp = $this->generateOtp();
                $pending = PendingRegistration::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'profile_photo_path' => $profilePhotoPath,
                    'otp_hash' => Hash::make($otp),
                    'otp_expires_at' => now()->addMinutes(5),
                    'otp_attempts' => 0,
                    'last_otp_sent_at' => now(),
                    'resend_count' => 0,
                ]);

                Mail::to($pending->email)->send(new RegistrationOtpMail($pending->name, $otp));

                return $pending;
            });
        } catch (TransportExceptionInterface $exception) {
            $this->cleanupFailedRegistration($profilePhotoPath, $exception);
            throw ValidationException::withMessages([
                'email' => 'We could not send the verification email. Please try registering again.',
            ]);
        } catch (Throwable $exception) {
            $this->cleanupFailedRegistration($profilePhotoPath, $exception, false);
            throw $exception;
        }

        if ($expiredPhotoPath) {
            Storage::disk('public')->delete($expiredPhotoPath);
        }

        return $pending;
    }

    public function resend(int $pendingId): PendingRegistration
    {
        $this->ensureOtpMailIsNotLogged('otp');

        try {
            return DB::transaction(function () use ($pendingId) {
                $pending = PendingRegistration::query()
                    ->whereKey($pendingId)
                    ->lockForUpdate()
                    ->first();

                if (! $pending) {
                    throw ValidationException::withMessages([
                        'otp' => 'Your registration session has expired. Please start again.',
                    ]);
                }

                if ($pending->last_otp_sent_at->addSeconds(60)->isFuture()) {
                    throw ValidationException::withMessages([
                        'otp' => 'Please wait before requesting another verification code.',
                    ]);
                }

                $windowStartedAt = $pending->resend_window_started_at;
                $resendCount = $pending->resend_count;
                if (! $windowStartedAt || $windowStartedAt->copy()->addHour()->isPast()) {
                    $windowStartedAt = now();
                    $resendCount = 0;
                }

                if ($resendCount >= 5) {
                    throw ValidationException::withMessages([
                        'otp' => 'You have reached the resend limit. Please try again after the hourly limit resets.',
                    ]);
                }

                $otp = $this->generateOtp();
                $pending->forceFill([
                    'otp_hash' => Hash::make($otp),
                    'otp_expires_at' => now()->addMinutes(5),
                    'otp_attempts' => 0,
                    'last_otp_sent_at' => now(),
                    'resend_count' => $resendCount + 1,
                    'resend_window_started_at' => $windowStartedAt,
                ])->save();

                Mail::to($pending->email)->send(new RegistrationOtpMail($pending->name, $otp));

                return $pending;
            });
        } catch (TransportExceptionInterface $exception) {
            Log::error('Registration verification email delivery failed.', [
                'exception_class' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'otp' => 'We could not send a new verification email. Your previous code is still valid. Please try again.',
            ]);
        }
    }

    public function verify(int $pendingId, string $otp): User|string
    {
        $result = DB::transaction(function () use ($pendingId, $otp) {
            $pending = PendingRegistration::query()
                ->whereKey($pendingId)
                ->lockForUpdate()
                ->first();

            if (! $pending) {
                return 'missing';
            }

            if ($pending->otp_expires_at->isPast()) {
                return 'expired';
            }

            if ($pending->otp_attempts >= 5) {
                return 'attempts_exhausted';
            }

            if (! Hash::check($otp, $pending->otp_hash)) {
                $pending->increment('otp_attempts');

                return $pending->otp_attempts >= 5 ? 'attempts_exhausted' : 'incorrect';
            }

            if (User::query()->where('email', $pending->email)->exists()) {
                $pending->delete();

                return 'email_exists';
            }

            $user = new User;
            $user->name = $pending->name;
            $user->email = $pending->email;
            $user->password = $pending->password;
            $user->profile_photo_path = $pending->profile_photo_path;
            $user->role = User::ROLE_BORROWER;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();

            $pending->profile_photo_path = null;
            $pending->save();
            $pending->delete();

            return $user;
        });

        if ($result instanceof User) {
            return $result;
        }

        $messages = [
            'missing' => 'Your registration session has expired. Please start again.',
            'expired' => 'That verification code has expired. Request a new code to continue.',
            'attempts_exhausted' => 'Too many incorrect attempts. Request a new code to continue.',
            'incorrect' => 'That verification code is incorrect. Please check it and try again.',
            'email_exists' => 'This email address is already registered. Please log in instead.',
        ];

        return $messages[$result] ?? 'Your registration could not be verified. Please start again.';
    }

    public function resendAvailableAt(PendingRegistration $pending): int
    {
        $availableAt = $pending->last_otp_sent_at->copy()->addSeconds(60);

        if ($pending->resend_count >= 5 && $pending->resend_window_started_at) {
            $availableAt = $availableAt->max($pending->resend_window_started_at->copy()->addHour());
        }

        return $availableAt->timestamp;
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function ensureOtpMailIsNotLogged(string $errorKey): void
    {
        $defaultMailer = config('mail.default');
        $mailerConfiguration = config("mail.mailers.{$defaultMailer}", []);

        if ($this->usesLoggingTransport($mailerConfiguration)) {
            throw ValidationException::withMessages([
                $errorKey => 'Email verification is not configured yet. Please try again later or contact the library administrator.',
            ]);
        }
    }

    private function usesLoggingTransport(array $configuration, array $seen = []): bool
    {
        if (($configuration['transport'] ?? null) === 'log') {
            return true;
        }

        foreach ($configuration['mailers'] ?? [] as $mailerName) {
            if (isset($seen[$mailerName])) {
                continue;
            }

            if ($this->usesLoggingTransport(
                config("mail.mailers.{$mailerName}", []),
                $seen + [$mailerName => true]
            )) {
                return true;
            }
        }

        return false;
    }

    private function cleanupFailedRegistration(?string $profilePhotoPath, Throwable $exception, bool $log = true): void
    {
        if ($profilePhotoPath) {
            Storage::disk('public')->delete($profilePhotoPath);
        }

        if ($log) {
            Log::error('Registration verification email delivery failed.', [
                'exception_class' => $exception::class,
            ]);
        }
    }
}
