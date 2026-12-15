<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_remember_cookie_uses_thirty_day_http_only_expiration(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $rememberCookie = collect($response->headers->getCookies())->first(
            fn ($cookie) => Str::startsWith($cookie->getName(), 'remember_web_')
        );

        $this->assertNotNull($rememberCookie);
        $this->assertTrue($rememberCookie->isHttpOnly());
        $this->assertEqualsWithDelta(now()->addDays(30)->getTimestamp(), $rememberCookie->getExpiresTime(), 5);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_does_not_create_a_persistent_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertNull($user->fresh()->remember_token);
        $sessionCookie = collect($response->headers->getCookies())->first(
            fn ($cookie) => $cookie->getName() === config('session.cookie')
        );
        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime());
    }

    public function test_logout_invalidates_a_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $rememberToken = $user->fresh()->remember_token;

        $this->post('/logout')->assertRedirect('/login');

        $this->assertNotSame($rememberToken, $user->fresh()->remember_token);
        $this->assertGuest();
    }

    public function test_server_rejects_a_session_idle_for_more_than_fifteen_minutes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $admin->forceFill(['last_activity_at' => now()->subMinutes(16)])->saveQuietly();

        $this->get('/admin/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHas('info', 'Your session has expired due to inactivity. Please log in again.');

        $this->assertGuest();
    }

    public function test_activity_endpoint_refreshes_server_activity_and_expired_heartbeat_logs_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson('/session/activity')
            ->assertOk()
            ->assertJsonStructure(['lastActivityAt']);
        $this->assertTrue($user->fresh()->last_activity_at->greaterThan(now()->subMinute()));

        $user->forceFill(['last_activity_at' => now()->subMinutes(16)])->saveQuietly();
        $this->postJson('/session/activity')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Your session has expired due to inactivity. Please log in again.']);

        $this->assertGuest();
    }
}
