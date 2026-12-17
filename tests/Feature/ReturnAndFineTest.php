<?php

namespace Tests\Feature;

use App\Events\AdminSidebarCountsChanged;
use App\Events\FineStatusChanged;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ReturnAndFineTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    private function createBook(int $total = 2, int $available = 1): Book
    {
        $category = Category::firstOrCreate(['name' => 'General']);

        return Book::create([
            'title' => 'Book '.uniqid(),
            'isbn' => 'ISBN-'.uniqid(),
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => $total,
            'available_copies' => $available,
        ]);
    }

    public function test_borrower_can_request_return_and_duplicate_is_blocked(): void
    {
        $borrower = User::factory()->create();
        $otherBorrower = User::factory()->create();
        $book = $this->createBook(2, 1);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(2),
            'borrowed_at' => now()->subDays(2),
            'due_date' => now()->addDay(),
        ]);

        // Other borrower cannot request return
        $this->actingAs($otherBorrower)
            ->post("/borrower/borrowings/{$borrowing->id}/return-request")
            ->assertForbidden();

        // Owner can request return; inventory not restored yet
        $this->actingAs($borrower)
            ->post("/borrower/borrowings/{$borrowing->id}/return-request")
            ->assertRedirect();

        $this->assertSame(Borrowing::RETURN_REQUESTED, $borrowing->fresh()->return_status);
        $this->assertSame(1, $book->fresh()->available_copies);

        // Duplicate return request blocked
        $this->actingAs($borrower)
            ->post("/borrower/borrowings/{$borrowing->id}/return-request")
            ->assertSessionHasErrors('borrow');
    }

    public function test_admin_confirms_return_on_due_date_restores_one_copy_with_no_fine(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 0, 0));

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook(2, 1);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'return_status' => Borrowing::RETURN_REQUESTED,
            'requested_at' => now()->subDays(3),
            'borrowed_at' => now()->subDays(3),
            'due_date' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/returns/{$borrowing->id}/confirm")
            ->assertRedirect();

        $this->assertSame(Borrowing::STATUS_RETURNED, $borrowing->fresh()->status);
        $this->assertSame(Borrowing::RETURN_CONFIRMED, $borrowing->fresh()->return_status);
        $this->assertSame(2, $book->fresh()->available_copies);
        $this->assertDatabaseCount('fines', 0);

        // Repeated confirmation is blocked and does not exceed total_copies
        $this->actingAs($admin)
            ->post("/admin/returns/{$borrowing->id}/confirm")
            ->assertSessionHasErrors('return');

        $this->assertSame(2, $book->fresh()->available_copies);

        Carbon::setTestNow();
    }

    public function test_overdue_return_generates_fine_blocks_borrowing_and_paying_restores_eligibility(): void
    {
        // Due Friday Dec 11, returned Wednesday Dec 16 -> 3 overdue working days -> ₱15.00
        $dueDate = Carbon::create(2026, 12, 11, 10, 0, 0);
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0));

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $otherBorrower = User::factory()->create();
        $book = $this->createBook(2, 1);
        $anotherBook = $this->createBook(2, 2);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => $dueDate->copy()->subDays(3),
            'borrowed_at' => $dueDate->copy()->subDays(3),
            'due_date' => $dueDate,
        ]);

        $this->actingAs($admin)
            ->post("/admin/returns/{$borrowing->id}/confirm")
            ->assertRedirect();

        $fine = Fine::where('borrowing_id', $borrowing->id)->firstOrFail();
        $this->assertSame(3, $fine->overdue_days);
        $this->assertSame('15.00', $fine->amount);
        $this->assertSame(Fine::STATUS_UNPAID, $fine->status);
        $this->assertTrue($borrower->fresh()->hasUnpaidFines());
        $this->actingAs($admin)
            ->get("/admin/fines/{$fine->id}/receipt")
            ->assertNotFound();

        // Borrower cannot submit new borrowing request while unpaid fine exists
        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $anotherBook->id])
            ->assertSessionHasErrors('borrow');

        // Borrower cannot mark fine as paid
        $this->actingAs($borrower)
            ->post("/admin/fines/{$fine->id}/pay")
            ->assertForbidden();

        // Admin records payment
        Event::fake([FineStatusChanged::class, AdminSidebarCountsChanged::class]);
        $this->actingAs($admin)
            ->post("/admin/fines/{$fine->id}/pay")
            ->assertRedirect();

        Event::assertDispatched(
            FineStatusChanged::class,
            fn ($event) => $event->fineId === $fine->id
                && $event->borrowerId === $borrower->id
                && $event->status === Fine::STATUS_PAID
                && $event->broadcastOn()[0]->name === "private-App.Models.User.{$borrower->id}"
                && $event->broadcastWith() === [
                    'activity' => 'fine_paid',
                    'fine_id' => $fine->id,
                    'status' => Fine::STATUS_PAID,
                ],
        );
        Event::assertDispatched(
            AdminSidebarCountsChanged::class,
            fn ($event) => $event->activity === 'fine_paid',
        );

        $this->actingAs($admin)
            ->from('/admin/fines')
            ->post("/admin/fines/{$fine->id}/pay")
            ->assertSessionHasErrors('fine');

        Event::assertDispatchedTimes(FineStatusChanged::class, 1);
        Event::assertDispatchedTimes(AdminSidebarCountsChanged::class, 1);
        $this->assertSame(Fine::STATUS_PAID, $fine->fresh()->status);
        $this->assertFalse($borrower->fresh()->hasUnpaidFines());

        $fine = $fine->fresh();
        $receiptNumber = sprintf('SF-FINE-%s-%06d', $fine->paid_at->format('Ymd'), $fine->id);
        $this->actingAs($admin)
            ->get("/admin/fines/{$fine->id}/receipt")
            ->assertOk()
            ->assertSee($receiptNumber)
            ->assertSee($book->title);

        $pdf = $this->actingAs($admin)->get("/admin/fines/{$fine->id}/receipt/download");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAs($borrower)
            ->get("/borrower/fines/{$fine->id}/receipt")
            ->assertOk()
            ->assertSee($receiptNumber);
        $this->actingAs($otherBorrower)
            ->get("/borrower/fines/{$fine->id}/receipt")
            ->assertForbidden();
        $this->actingAs($borrower)
            ->get('/borrower/fines')
            ->assertInertia(fn ($page) => $page
                ->where('fines.data.0.status', Fine::STATUS_PAID)
            );

        // Borrowing eligibility restored
        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $anotherBook->id])
            ->assertRedirect();

        Carbon::setTestNow();
    }

    public function test_return_fine_uses_the_configured_working_day_rate(): void
    {
        $dueDate = Carbon::create(2026, 12, 11, 10, 0, 0);
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0));
        LibrarySetting::current()->update(['fine_rate_per_working_day' => 7.5]);

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook(2, 1);
        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => $dueDate->copy()->subDays(3),
            'borrowed_at' => $dueDate->copy()->subDays(3),
            'due_date' => $dueDate,
        ]);

        $this->actingAs($admin)
            ->post("/admin/returns/{$borrowing->id}/confirm")
            ->assertRedirect();

        $this->assertSame('22.50', Fine::where('borrowing_id', $borrowing->id)->firstOrFail()->amount);

        Carbon::setTestNow();
    }

    public function test_role_access_for_returns_and_fines(): void
    {
        $borrower = User::factory()->create();
        $admin = $this->createAdmin();

        $this->actingAs($borrower)->get('/admin/returns')->assertForbidden();
        $this->actingAs($borrower)->get('/admin/fines')->assertForbidden();
        $this->actingAs($admin)->get('/borrower/fines')->assertForbidden();

        $this->actingAs($admin)->get('/admin/returns')->assertOk();
        $this->actingAs($admin)->get('/admin/fines')->assertOk();
        $this->actingAs($borrower)->get('/borrower/fines')->assertOk();
    }
}
