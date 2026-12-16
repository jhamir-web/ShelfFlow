<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationOtpMail;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_are_created_only_after_email_verification(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('registration.verify.show', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseHas('pending_registrations', ['email' => 'test@example.com']);

        $pending = PendingRegistration::where('email', 'test@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('password', $pending->password));
        $this->assertNotSame('password', $pending->otp_hash);
        $this->assertSame(0, $pending->otp_attempts);

        $otp = $this->latestOtp();
        $this->post('/verify-registration', ['otp' => $otp])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('pending_registrations', ['email' => 'test@example.com']);
        $this->assertSame(User::ROLE_BORROWER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, User::where('email', 'test@example.com')->count());
    }

    public function test_borrower_can_register_with_an_optional_profile_photo(): void
    {
        Storage::fake('public');
        Mail::fake();

        $this->post('/register', [
            'name' => 'Photo Borrower',
            'email' => 'photo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'avatar' => UploadedFile::fake()->createWithContent(
                'borrower.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
            ),
        ])->assertRedirect(route('registration.verify.show', absolute: false));

        $pending = PendingRegistration::where('email', 'photo@example.com')->firstOrFail();
        Storage::disk('public')->assertExists($pending->profile_photo_path);
        $this->post('/verify-registration', ['otp' => $this->latestOtp()])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'photo@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        Storage::disk('public')->assertExists($user->profile_photo_path);
        $this->assertSame(User::ROLE_BORROWER, $user->role);
        $this->assertSame(Storage::disk('public')->url($user->profile_photo_path), $user->avatar);
    }

    public function test_registration_rejects_an_unsupported_profile_photo(): void
    {
        Storage::fake('public');

        $this->from('/register')
            ->post('/register', [
                'name' => 'Photo Borrower',
                'email' => 'photo@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'avatar' => UploadedFile::fake()->create('avatar.svg', 100, 'image/svg+xml'),
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('avatar');

        $this->assertDatabaseMissing('users', ['email' => 'photo@example.com']);
    }

    public function test_valid_pending_registration_is_not_replaced_by_a_duplicate_request(): void
    {
        Mail::fake();

        $registration = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $this->post('/register', $registration)->assertRedirect('/verify-registration');
        $this->from('/register')
            ->post('/register', $registration)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('pending_registrations', 1);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_incorrect_otp_attempts_are_limited(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $validOtp = $this->latestOtp();
        $invalidOtp = $validOtp === '999999' ? '111111' : '999999';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/verify-registration', ['otp' => $invalidOtp])
                ->assertSessionHasErrors('otp');
        }

        $this->assertDatabaseHas('pending_registrations', [
            'email' => 'test@example.com',
            'otp_attempts' => 5,
        ]);

        $this->post('/verify-registration', ['otp' => $validOtp])
            ->assertSessionHasErrors('otp');
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_resend_invalidates_the_previous_code(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        $oldOtp = $this->latestOtp();

        $this->travel(60)->seconds();
        $this->post('/verify-registration/resend')
            ->assertRedirect(route('registration.verify.show', absolute: false));

        $sent = Mail::sent(RegistrationOtpMail::class);
        $this->assertCount(2, $sent);
        $newOtp = $sent->last()->otp;
        $this->assertNotSame($oldOtp, $newOtp);

        $this->post('/verify-registration', ['otp' => $oldOtp])
            ->assertSessionHasErrors('otp');
        $this->post('/verify-registration', ['otp' => $newOtp])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_resend_is_blocked_during_the_cooldown(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->post('/verify-registration/resend')->assertSessionHasErrors('otp');
        $this->assertCount(1, Mail::sent(RegistrationOtpMail::class));
    }

    public function test_expired_code_is_rejected(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        $otp = $this->latestOtp();

        $this->travel(6)->minutes();
        $this->post('/verify-registration', ['otp' => $otp])
            ->assertSessionHasErrors('otp');
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_resend_limit_is_enforced_server_side(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        for ($resend = 0; $resend < 5; $resend++) {
            $this->travel(60)->seconds();
            $this->post('/verify-registration/resend')
                ->assertRedirect(route('registration.verify.show', absolute: false));
        }

        $this->travel(60)->seconds();
        $this->post('/verify-registration/resend')
            ->assertSessionHasErrors('otp');

        $this->assertCount(6, Mail::sent(RegistrationOtpMail::class));
        $this->assertDatabaseHas('pending_registrations', [
            'email' => 'test@example.com',
            'resend_count' => 5,
        ]);

        $this->travel(56)->minutes();
        $this->post('/verify-registration/resend')
            ->assertRedirect(route('registration.verify.show', absolute: false));
        $this->assertDatabaseHas('pending_registrations', [
            'email' => 'test@example.com',
            'resend_count' => 1,
        ]);
    }

    public function test_verification_page_exposes_only_the_masked_email_and_not_the_otp(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->get('/verify-registration')
            ->assertInertia(fn ($page) => $page
                ->component('auth/VerifyRegistration')
                ->where('email', 't***@example.com')
                ->missing('otp')
                ->missing('otp_hash')
            );
    }

    public function test_registration_does_not_send_otp_through_a_logging_mailer(): void
    {
        Mail::fake();
        config([
            'mail.default' => 'log',
            'mail.mailers.log' => ['transport' => 'log'],
        ]);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('pending_registrations', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertCount(0, Mail::sent(RegistrationOtpMail::class));
    }

    public function test_mail_delivery_failure_leaves_no_pending_registration(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('test@example.com')
            ->andThrow(new TransportException('Mail transport unavailable.'));

        $this->from('/register')
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('pending_registrations', 0);
        $this->assertDatabaseCount('users', 0);
    }

    private function latestOtp(): string
    {
        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });

        return $otp;
    }
}
