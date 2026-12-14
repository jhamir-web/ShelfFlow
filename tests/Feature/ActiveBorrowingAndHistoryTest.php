<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveBorrowingAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_active_borrowings_and_borrower_is_blocked(): void
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'General']);
        $book = Book::create([
            'title' => 'Pragmatic Programmer',
            'isbn' => 'ISBN-PP',
            'author' => 'Hunt & Thomas',
            'category_id' => $category->id,
            'total_copies' => 3,
            'available_copies' => 2,
        ]);

        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now('Asia/Manila')->subDays(5),
            'borrowed_at' => now('Asia/Manila')->subDays(5),
            'due_date' => now('Asia/Manila')->subDay(),
        ]);

        $this->actingAs($borrower)->get('/admin/active-borrowings')->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/active-borrowings?filter=overdue')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Borrowings/Active')
                ->has('borrowings.data', 1)
                ->where('borrowings.data.0.is_overdue', true)
            );
    }

    public function test_borrower_history_shows_only_own_records(): void
    {
        $borrower = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::create(['name' => 'General']);
        $book = Book::create([
            'title' => 'Clean Code',
            'isbn' => 'ISBN-CC',
            'author' => 'Robert Martin',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 1,
        ]);

        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now()->subDays(4),
            'returned_at' => now()->subDay(),
        ]);

        Borrowing::create([
            'user_id' => $other->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(2),
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/history')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('borrower/Borrowings/History')
                ->has('borrowings.data', 1)
                ->where('borrowings.data.0.status', Borrowing::STATUS_RETURNED)
            );
    }
}
