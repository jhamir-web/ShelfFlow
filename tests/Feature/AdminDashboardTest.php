<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_cannot_access_admin_dashboard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $borrower = User::factory()->create();
        $this->actingAs($borrower)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_dashboard_displays_accurate_database_statistics(): void
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $borrower1 = User::factory()->create();
        $borrower2 = User::factory()->create();

        $category = Category::create(['name' => 'Technology']);
        $book1 = Book::create([
            'title' => 'Laravel Guide',
            'isbn' => 'ISBN-1',
            'author' => 'Author 1',
            'category_id' => $category->id,
            'cover_image_mime' => 'image/png',
            'cover_image_data' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
            'total_copies' => 5,
            'available_copies' => 3,
        ]);
        $book2 = Book::create([
            'title' => 'Vue 3 Guide',
            'isbn' => 'ISBN-2',
            'author' => 'Author 2',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        // 1 overdue approved borrowing with return requested
        Borrowing::create([
            'user_id' => $borrower1->id,
            'book_id' => $book1->id,
            'status' => Borrowing::STATUS_APPROVED,
            'return_status' => Borrowing::RETURN_REQUESTED,
            'requested_at' => now('Asia/Manila')->subDays(5),
            'borrowed_at' => now('Asia/Manila')->subDays(5),
            'due_date' => now('Asia/Manila')->subDays(2),
        ]);

        // 1 pending borrow request
        Borrowing::create([
            'user_id' => $borrower2->id,
            'book_id' => $book2->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now('Asia/Manila'),
        ]);

        // 1 returned borrowing with unpaid fine
        $returned = Borrowing::create([
            'user_id' => $borrower1->id,
            'book_id' => $book1->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'requested_at' => now('Asia/Manila')->subDays(10),
            'returned_at' => now('Asia/Manila')->subDay(),
        ]);

        Fine::create([
            'borrowing_id' => $returned->id,
            'user_id' => $borrower1->id,
            'overdue_days' => 2,
            'amount' => 10.00,
            'status' => Fine::STATUS_UNPAID,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Dashboard')
                ->where('stats.totalBorrowers', 2)
                ->where('stats.totalBooks', 2)
                ->where('stats.availableCopies', 5)
                ->where('stats.currentlyBorrowed', 1)
                ->where('stats.pendingBorrowRequests', 1)
                ->where('stats.pendingReturnRequests', 1)
                ->where('stats.overdueBorrowings', 1)
                ->where('stats.outstandingFines', 10)
                ->has('recentTransactions', 3)
                ->has('recentBorrowers', 2)
                ->has('popularBooks', 2)
                ->where('popularBooks.0.title', 'Laravel Guide')
                ->where('recentTransactions.0.book.cover_url', null)
                ->where('recentTransactions.1.book.cover_url', fn ($url) => str_contains($url, "/books/{$book1->id}/cover"))
                ->where('popularBooks.0.cover_url', fn ($url) => str_contains($url, "/books/{$book1->id}/cover"))
                ->where('popularBooks.1.cover_url', null)
            );
    }
}
