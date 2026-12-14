<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_root_redirects_admins_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect('/admin/dashboard');
    }

    public function test_root_redirects_borrowers_to_the_borrower_dashboard(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/')
            ->assertRedirect('/borrower/dashboard');
    }

    public function test_inactive_borrower_is_logged_out_when_visiting_root(): void
    {
        $borrower = User::factory()->create(['is_active' => false]);

        $this->actingAs($borrower)
            ->followingRedirects()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('auth/Login'));

        $this->assertGuest();
    }

    public function test_authenticated_borrowers_are_redirected_to_the_borrower_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertRedirect('/borrower/dashboard');
    }
}
