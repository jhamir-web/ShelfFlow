<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BorrowerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_non_admins_cannot_access_borrower_management(): void
    {
        $borrower = User::factory()->create();

        $this->get('/admin/borrowers')->assertRedirect('/login');
        $this->actingAs($borrower)->get('/admin/borrowers')->assertForbidden();
        $this->actingAs($borrower)->get("/admin/borrowers/{$borrower->id}")->assertForbidden();
        $this->actingAs($borrower)->post("/admin/borrowers/{$borrower->id}/toggle-status")->assertForbidden();
    }

    public function test_admin_can_list_search_filter_and_paginate_borrowers(): void
    {
        $admin = $this->createAdmin();

        User::factory()->create(['name' => 'Alice Reader', 'email' => 'alice@example.com', 'is_active' => true]);
        User::factory()->create(['name' => 'Bob Inactive', 'email' => 'bob@example.com', 'is_active' => false]);

        $this->actingAs($admin)
            ->get('/admin/borrowers?search=Alice')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Borrowers/Index')
                ->has('borrowers.data', 1)
                ->where('borrowers.data.0.name', 'Alice Reader')
            );

        $this->actingAs($admin)
            ->get('/admin/borrowers?status=inactive')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('borrowers.data', 1)
                ->where('borrowers.data.0.name', 'Bob Inactive')
            );
    }

    public function test_admin_can_view_borrower_details_and_toggle_status(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create(['is_active' => true]);

        $category = Category::create(['name' => 'General']);
        $book = Book::create([
            'title' => 'Clean Architecture',
            'isbn' => 'ISBN-CA',
            'author' => 'Robert Martin',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 1,
        ]);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
            'borrowed_at' => now(),
            'due_date' => now()->addDays(3),
        ]);

        Fine::create([
            'borrowing_id' => $borrowing->id,
            'user_id' => $borrower->id,
            'overdue_days' => 1,
            'amount' => 5.00,
            'status' => Fine::STATUS_UNPAID,
        ]);

        $this->actingAs($admin)
            ->get("/admin/borrowers/{$borrower->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Borrowers/Show')
                ->where('borrower.id', $borrower->id)
                ->where('summary.activeBorrowings', 1)
                ->where('summary.unpaidFines', 5)
            );

        // Deactivate borrower
        $this->actingAs($admin)
            ->post("/admin/borrowers/{$borrower->id}/toggle-status")
            ->assertRedirect();
        $this->assertFalse($borrower->fresh()->is_active);

        // Activate borrower
        $this->actingAs($admin)
            ->post("/admin/borrowers/{$borrower->id}/toggle-status")
            ->assertRedirect();
        $this->assertTrue($borrower->fresh()->is_active);

        // Admin cannot deactivate own account
        $this->actingAs($admin)
            ->post("/admin/borrowers/{$admin->id}/toggle-status")
            ->assertSessionHasErrors('borrower');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_delete_another_borrower_without_being_logged_out(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();

        $this->actingAs($admin)
            ->delete("/admin/borrowers/{$borrower->id}")
            ->assertRedirect('/admin/borrowers')
            ->assertSessionHas('success', 'Borrower account deleted successfully.');

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseMissing('users', ['id' => $borrower->id]);
    }

    public function test_admin_can_reset_borrower_password_once_and_borrower_is_required_to_change_it(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $temporaryPassword = 'Temp-Password-92';
        $detailsUrl = "/admin/borrowers/{$borrower->id}";

        $this->actingAs($admin)
            ->from($detailsUrl)
            ->post("{$detailsUrl}/reset-password", ['temporary_password' => $temporaryPassword])
            ->assertRedirect($detailsUrl)
            ->assertSessionHas('temporaryPassword');

        $this->assertNotSame($temporaryPassword, session('temporaryPassword'));

        $borrower->refresh();
        $this->assertTrue($borrower->must_change_password);
        $this->assertTrue(Hash::check($temporaryPassword, $borrower->password));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => Notification::TYPE_SECURITY_PASSWORD_RESET,
            'message' => 'Your password has been reset by the library administrator. Please log in and change your temporary password.',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $borrower->id,
            'message' => $temporaryPassword,
        ]);

        $this->get($detailsUrl)
            ->assertInertia(fn ($page) => $page->where('flash.temporaryPassword', $temporaryPassword));
        $this->get($detailsUrl)
            ->assertInertia(fn ($page) => $page->where('flash.temporaryPassword', null));

        $this->post('/logout');
        $this->post('/login', [
            'email' => $borrower->email,
            'password' => $temporaryPassword,
        ])->assertRedirect('/settings/password');
        $this->get('/admin/dashboard')->assertRedirect('/settings/password');
    }

    public function test_admin_can_reset_a_borrower_password_without_entering_a_temporary_password(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();

        $this->actingAs($admin)
            ->post("/admin/borrowers/{$borrower->id}/reset-password")
            ->assertRedirect()
            ->assertSessionHas('temporaryPassword');

        $temporaryPassword = Crypt::decryptString(session('temporaryPassword'));
        $this->assertIsString($temporaryPassword);
        $this->assertGreaterThanOrEqual(8, strlen($temporaryPassword));
        $this->assertTrue(Hash::check($temporaryPassword, $borrower->fresh()->password));
        $this->assertTrue($borrower->fresh()->must_change_password);
    }

    public function test_inactive_borrower_cannot_login_or_access_protected_routes_and_reactivation_restores_access(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create(['is_active' => false]);

        // Inactive borrower login is blocked with clear deactivation message
        $this->post('/login', [
            'email' => $borrower->email,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'Your ShelfFlow account has been deactivated. Please contact the library administrator for assistance.',
        ]);
        $this->assertGuest();

        // Inactive borrower cannot access protected borrower routes even if already authenticated
        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertRedirect('/login');
        $this->assertGuest();

        // Admin login remains functional
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->post('/logout');

        // Reactivating borrower restores login
        $this->actingAs($admin)
            ->post("/admin/borrowers/{$borrower->id}/toggle-status")
            ->assertRedirect();
        $this->post('/logout');

        $this->post('/login', [
            'email' => $borrower->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($borrower);
    }
}
