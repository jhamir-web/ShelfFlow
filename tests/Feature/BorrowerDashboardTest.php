<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_admins_cannot_access_borrower_dashboard(): void
    {
        $this->get('/borrower/dashboard')->assertRedirect('/login');

        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->get('/borrower/dashboard')
            ->assertForbidden();
    }

    public function test_borrower_dashboard_shows_only_authenticated_borrower_data_and_empty_state(): void
    {
        $borrower = User::factory()->create();
        $otherBorrower = User::factory()->create();

        // Empty state first
        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('borrower/Dashboard')
                ->where('stats.currentlyBorrowed', 0)
                ->where('stats.pendingRequests', 0)
                ->where('stats.overdueBooks', 0)
                ->where('stats.outstandingFines', 0)
                ->has('activeBorrowings', 0)
            );

        $category = Category::create(['name' => 'Fiction']);
        $book = Book::create([
            'title' => 'Dune',
            'isbn' => 'ISBN-DUNE',
            'author' => 'Frank Herbert',
            'category_id' => $category->id,
            'total_copies' => 3,
            'available_copies' => 2,
        ]);

        // Other borrower's borrowing & fine (must not leak)
        $otherReturned = Borrowing::create([
            'user_id' => $otherBorrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now('Asia/Manila')->subDays(6),
            'returned_at' => now('Asia/Manila')->subDay(),
        ]);
        Fine::create([
            'borrowing_id' => $otherReturned->id,
            'user_id' => $otherBorrower->id,
            'overdue_days' => 2,
            'amount' => 10.00,
            'status' => Fine::STATUS_UNPAID,
        ]);

        // Authenticated borrower's overdue approved borrowing
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now('Asia/Manila')->subDays(5),
            'borrowed_at' => now('Asia/Manila')->subDays(5),
            'due_date' => now('Asia/Manila')->subDays(2),
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.currentlyBorrowed', 1)
                ->where('stats.overdueBooks', 1)
                ->where('stats.outstandingFines', 0)
                ->has('activeBorrowings', 1)
            );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => 'overdue',
        ]);
    }
}
