<?php

namespace Tests\Feature;

use App\Events\BorrowingStatusChanged;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BorrowingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    private function createBook(int $copies = 3): Book
    {
        $category = Category::firstOrCreate(['name' => 'General']);

        return Book::create([
            'title' => 'Book '.uniqid(),
            'isbn' => 'ISBN-'.uniqid(),
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => $copies,
            'available_copies' => $copies,
        ]);
    }

    public function test_borrower_can_request_and_cancel_pending_borrowing_without_reducing_copies(): void
    {
        $borrower = User::factory()->create();
        $book = $this->createBook(2);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertRedirect();

        $borrowing = Borrowing::firstOrFail();
        $this->assertSame(Borrowing::STATUS_PENDING, $borrowing->status);
        $this->assertSame(2, $book->fresh()->available_copies);

        // Another borrower cannot cancel it
        $otherBorrower = User::factory()->create();
        $this->actingAs($otherBorrower)
            ->delete("/borrower/borrowings/{$borrowing->id}")
            ->assertForbidden();

        // Owner can cancel pending request
        $this->actingAs($borrower)
            ->delete("/borrower/borrowings/{$borrowing->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('borrowings', ['id' => $borrowing->id]);
    }

    public function test_duplicate_pending_or_approved_requests_are_blocked(): void
    {
        $borrower = User::factory()->create();
        $book = $this->createBook(2);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertRedirect();

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertSessionHasErrors('borrow');
    }

    public function test_borrower_cannot_request_a_book_with_no_available_copies(): void
    {
        $borrower = User::factory()->create();
        $book = $this->createBook(1);
        $book->update(['available_copies' => 0]);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertSessionHasErrors('borrow');

        $this->assertDatabaseMissing('borrowings', [
            'user_id' => $borrower->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_maximum_three_active_approved_borrowings_is_enforced(): void
    {
        $borrower = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $book = $this->createBook(2);
            Borrowing::create([
                'user_id' => $borrower->id,
                'book_id' => $book->id,
                'status' => Borrowing::STATUS_APPROVED,
                'requested_at' => now(),
                'borrowed_at' => now(),
                'due_date' => now()->addDays(3),
            ]);
        }

        $fourthBook = $this->createBook(2);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $fourthBook->id])
            ->assertSessionHasErrors('borrow');
    }

    public function test_borrower_request_uses_the_configured_active_limit(): void
    {
        LibrarySetting::current()->update(['max_active_borrowings' => 1]);
        $borrower = User::factory()->create();
        $activeBook = $this->createBook(2);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $activeBook->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
            'borrowed_at' => now(),
            'due_date' => now()->addDays(3),
        ]);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $this->createBook(2)->id])
            ->assertSessionHasErrors('borrow');
    }

    public function test_unpaid_fines_integration_point_blocks_new_borrowing(): void
    {
        $borrower = User::factory()->create();
        $book = $this->createBook(2);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now()->subDays(5),
        ]);

        Fine::create([
            'borrowing_id' => $borrowing->id,
            'user_id' => $borrower->id,
            'overdue_days' => 2,
            'amount' => 10.00,
            'status' => Fine::STATUS_UNPAID,
        ]);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertSessionHasErrors('borrow');
    }

    public function test_admin_approval_decrements_copies_and_sets_working_day_due_date(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 10, 0, 0)); // Friday

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook(1);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$borrowing->id}/approve")
            ->assertRedirect();

        $borrowing->refresh();
        $book->refresh();

        $this->assertSame(Borrowing::STATUS_APPROVED, $borrowing->status);
        $this->assertSame($admin->id, $borrowing->approved_by);
        $this->assertSame(0, $book->available_copies);
        $this->assertSame('2026-12-16', $borrowing->due_date->toDateString()); // Wednesday

        Carbon::setTestNow();
    }

    public function test_admin_approval_uses_configured_loan_duration_and_active_limit(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 10, 0, 0));
        LibrarySetting::current()->update([
            'borrowing_period_days' => 5,
            'max_active_borrowings' => 1,
        ]);

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $firstBook = $this->createBook(2);
        $firstBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $firstBook->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$firstBorrowing->id}/approve")
            ->assertRedirect();

        $this->assertSame('2026-12-18', $firstBorrowing->fresh()->due_date->toDateString());

        $secondBook = $this->createBook(2);
        $secondBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $secondBook->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$secondBorrowing->id}/approve")
            ->assertSessionHasErrors('borrowing');

        $this->assertSame(Borrowing::STATUS_PENDING, $secondBorrowing->fresh()->status);

        Carbon::setTestNow();
    }

    public function test_admin_cannot_approve_when_no_copies_available_and_can_reject(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook(1);
        $book->update(['available_copies' => 0]);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$borrowing->id}/approve")
            ->assertSessionHasErrors('borrowing');

        $this->assertSame(0, $book->fresh()->available_copies);

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$borrowing->id}/reject", ['remarks' => 'The library copy is reserved.'])
            ->assertRedirect();

        $this->assertSame(Borrowing::STATUS_REJECTED, $borrowing->fresh()->status);
        $this->assertSame('The library copy is reserved.', $borrowing->fresh()->rejection_reason);
        $this->assertSame($admin->id, $borrowing->fresh()->rejected_by);
        $this->assertNotNull($borrowing->fresh()->rejected_at);
    }

    public function test_rejection_remarks_are_required_and_do_not_change_book_availability(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook(2);
        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$borrowing->id}/reject", ['remarks' => " \t "])
            ->assertSessionHasErrors('remarks');

        $this->assertSame(Borrowing::STATUS_PENDING, $borrowing->fresh()->status);

        $this->actingAs($borrower)
            ->get('/borrower/history')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('borrowings.data.0.rejection_reason', null));

        $this->actingAs($admin)
            ->post("/admin/borrowings/{$borrowing->id}/reject", ['remarks' => 'Duplicate request.'])
            ->assertRedirect();
        $this->assertSame($book->available_copies, $book->fresh()->available_copies);

        $this->actingAs($borrower)
            ->get('/borrower/history')
            ->assertInertia(fn ($page) => $page->where('borrowings.data.0.rejection_reason', 'Duplicate request.'));
    }

    public function test_role_access_restrictions_are_enforced(): void
    {
        $borrower = User::factory()->create();
        $admin = $this->createAdmin();

        $this->actingAs($borrower)->get('/admin/borrowings')->assertForbidden();
        $this->actingAs($admin)->get('/borrower/books')->assertForbidden();
        $this->actingAs($admin)->get('/borrower/borrowings')->assertForbidden();
    }

    public function test_admin_borrow_requests_lists_pending_requests_before_other_statuses(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook();

        $olderPending = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now()->subDays(5),
        ]);
        $newerPending = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now()->subDays(3),
        ]);
        $approved = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subHour(),
        ]);
        $rejected = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_REJECTED,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/borrowings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('borrowings.data.0.id', $newerPending->id)
                ->where('borrowings.data.1.id', $olderPending->id)
                ->where('borrowings.data.2.id', $rejected->id)
                ->where('borrowings.data.3.id', $approved->id)
                ->where('borrowings.data.0.status', Borrowing::STATUS_PENDING)
            );
    }

    public function test_borrower_my_borrowings_lists_active_then_pending_before_other_statuses(): void
    {
        $borrower = User::factory()->create();

        $approved = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(5),
        ]);
        $olderPending = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now()->subDays(4),
        ]);
        $newerPending = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now()->subDays(3),
        ]);
        $rejected = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_REJECTED,
            'requested_at' => now(),
        ]);
        $returned = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now()->subDay(),
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/borrowings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('borrowings.data.0.id', $approved->id)
                ->where('borrowings.data.1.id', $newerPending->id)
                ->where('borrowings.data.2.id', $olderPending->id)
                ->where('borrowings.data.3.id', $rejected->id)
                ->where('borrowings.data.4.id', $returned->id)
            );
    }

    public function test_borrower_my_borrowings_marks_approved_books_overdue_after_the_due_date(): void
    {
        $borrower = User::factory()->create();
        $todayStart = now('Asia/Manila')->startOfDay();

        $dueToday = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subHour(),
            'due_date' => $todayStart->copy()->addHours(12),
        ]);
        $overdue = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $this->createBook()->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(2),
            'due_date' => $todayStart->copy()->subDay(),
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/borrowings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('borrowings.data.0.id', $dueToday->id)
                ->where('borrowings.data.0.is_overdue', false)
                ->where('borrowings.data.1.id', $overdue->id)
                ->where('borrowings.data.1.is_overdue', true)
            );
    }

    public function test_borrower_book_browsing_includes_cover_url_and_null_placeholder(): void
    {
        $borrower = User::factory()->create();
        $category = Category::firstOrCreate(['name' => 'General']);

        $bookWithCover = Book::create([
            'title' => 'Book With Cover',
            'isbn' => 'ISBN-COVER-1',
            'author' => 'Author A',
            'category_id' => $category->id,
            'cover_image_mime' => 'image/png',
            'cover_image_data' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        Book::create([
            'title' => 'Book Without Cover',
            'isbn' => 'ISBN-NOCOVER-2',
            'author' => 'Author B',
            'category_id' => $category->id,
            'cover_image_mime' => null,
            'cover_image_data' => null,
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/books')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('books.data', 2)
                ->where('books.data.0.title', 'Book With Cover')
                ->where('books.data.0.cover_url', fn ($url) => str_contains($url, "/books/{$bookWithCover->id}/cover"))
                ->where('books.data.1.title', 'Book Without Cover')
                ->where('books.data.1.cover_url', null)
            );
    }

    public function test_browse_books_exposes_the_borrowing_id_for_return_actions(): void
    {
        $borrower = User::factory()->create();
        $book = $this->createBook(2);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'borrower_name' => $borrower->name,
            'borrower_email' => $borrower->email,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
            'borrowed_at' => now(),
            'due_date' => now()->addDays(3),
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/books')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('borrowingSummary.approvedBorrowings.0.book_id', $book->id)
                ->where('borrowingSummary.approvedBorrowings.0.borrowing_id', $borrowing->id)
                ->where('borrowingSummary.approvedBorrowings.0.return_status', Borrowing::RETURN_NONE)
            );
    }

    public function test_borrowing_lifecycle_event_is_dispatched_to_private_borrower_and_admin_channels(): void
    {
        $event = new BorrowingStatusChanged(
            activity: 'approved',
            borrowingId: 12,
            borrowerId: 34,
            bookId: 56,
            bookTitle: 'Test Book',
            status: Borrowing::STATUS_APPROVED,
            returnStatus: Borrowing::RETURN_NONE,
            availableCopies: 1,
            borrowerName: 'Test Borrower',
        );

        $channels = $event->broadcastOn();

        $this->assertSame('private-App.Models.User.34', $channels[0]->name);
        $this->assertSame('private-admin', $channels[1]->name);
        $this->assertSame('borrowing.lifecycle', $event->broadcastAs());
        $this->assertSame([
            'activity' => 'approved',
            'borrowing_id' => 12,
            'borrower_id' => 34,
            'borrower_name' => 'Test Borrower',
            'book_id' => 56,
            'book_title' => 'Test Book',
            'status' => Borrowing::STATUS_APPROVED,
            'return_status' => Borrowing::RETURN_NONE,
            'available_copies' => 1,
        ], $event->broadcastWith());
    }

    public function test_request_broadcasts_a_borrowing_lifecycle_event(): void
    {
        Event::fake([BorrowingStatusChanged::class]);

        $borrower = User::factory()->create();
        $book = $this->createBook(2);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertRedirect();

        Event::assertDispatched(
            BorrowingStatusChanged::class,
            fn (BorrowingStatusChanged $event) => $event->activity === 'requested'
                && $event->borrowerId === $borrower->id
                && $event->bookId === $book->id
                && $event->status === Borrowing::STATUS_PENDING
        );
    }

    public function test_broadcast_failure_does_not_fail_the_borrowing_request(): void
    {
        $borrower = User::factory()->create();
        $book = $this->createBook(2);

        $events = Mockery::mock(Dispatcher::class);
        $events->shouldReceive('dispatch')
            ->andReturnUsing(function ($event) {
                if ($event instanceof BorrowingStatusChanged) {
                    throw new RuntimeException('Reverb unavailable');
                }

                return null;
            });
        app()->instance('events', $events);
        Event::swap($events);

        $this->actingAs($borrower);

        $this->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertRedirect();

        $this->assertDatabaseHas('borrowings', [
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
        ]);
    }
}
