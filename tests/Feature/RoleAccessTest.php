<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_always_creates_a_borrower_and_ignores_role_escalation(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test Borrower',
            'email' => 'borrower@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect('/verify-registration');

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });
        $this->post('/verify-registration', ['otp' => $otp])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'borrower@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::ROLE_BORROWER, $user->role);
        $this->assertTrue($user->isBorrower());
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_users_are_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect('/admin/dashboard');
    }

    public function test_borrowers_cannot_access_admin_routes(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/admin/dashboard')
            ->assertForbidden();

        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertOk();
    }

    public function test_admins_cannot_access_borrower_routes(): void
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->get('/borrower/dashboard')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_artisan_command_creates_an_admin_account(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Library Admin')
            ->expectsQuestion('Email address', 'admin@shelfflow.test')
            ->expectsQuestion('Password', 'SecretPass123!')
            ->expectsQuestion('Confirm password', 'SecretPass123!')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@shelfflow.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_both_roles_redirect_to_login_on_logout(): void
    {
        $borrower = User::factory()->create();
        $this->actingAs($borrower)
            ->post('/logout')
            ->assertRedirect('/login');
        $this->assertGuest();

        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect('/login');
        $this->assertGuest();
    }
}
