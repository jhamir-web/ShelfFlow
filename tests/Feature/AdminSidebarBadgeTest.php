<?php

namespace Tests\Feature;

use App\Events\AdminSidebarCountsChanged;
use App\Models\Book;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminSidebarBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_counts_track_pending_requests_returns_unpaid_charges_and_fines(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Badge Counts']);
        $book = Book::create([
            'title' => 'Badge Count Book',
            'isbn' => 'ISBN-BADGE-COUNT',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 3,
            'available_copies' => 2,
        ]);

        $pending = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);
        $awaitingInspection = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'return_status' => Borrowing::RETURN_REQUESTED,
            'requested_at' => now()->subDay(),
        ]);
        $chargeBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'requested_at' => now()->subDays(2),
        ]);
        $charge = BookCharge::create([
            'borrowing_id' => $chargeBorrowing->id,
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'charge_type' => BookCharge::TYPE_DAMAGE,
            'amount' => 75,
            'reason' => 'Damaged cover',
            'status' => BookCharge::STATUS_UNPAID,
        ]);
        $paidChargeBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'requested_at' => now()->subDays(3),
        ]);
        BookCharge::create([
            'borrowing_id' => $paidChargeBorrowing->id,
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'charge_type' => BookCharge::TYPE_LOST,
            'amount' => 100,
            'reason' => 'Lost book',
            'status' => BookCharge::STATUS_PAID,
        ]);
        $fineBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'requested_at' => now()->subDays(4),
        ]);
        $fine = Fine::create([
            'borrowing_id' => $fineBorrowing->id,
            'user_id' => $borrower->id,
            'overdue_days' => 2,
            'amount' => 10,
            'status' => Fine::STATUS_UNPAID,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('adminSidebarCounts.pendingBorrowings', 1)
                ->where('adminSidebarCounts.pendingReturns', 1)
                ->where('adminSidebarCounts.unpaidCharges', 1)
                ->where('adminSidebarCounts.unpaidFines', 1)
            );

        $pending->update(['status' => Borrowing::STATUS_REJECTED]);
        $awaitingInspection->update([
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
        ]);
        Event::fake([AdminSidebarCountsChanged::class]);

        $this->post("/admin/charges/{$charge->id}/pay")
            ->assertRedirect();

        Event::assertDispatched(AdminSidebarCountsChanged::class, fn ($event) => $event->activity === 'charge_paid');

        $fine->update(['status' => Fine::STATUS_PAID]);
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('adminSidebarCounts.pendingBorrowings', 0)
                ->where('adminSidebarCounts.pendingReturns', 0)
                ->where('adminSidebarCounts.unpaidCharges', 0)
                ->where('adminSidebarCounts.unpaidFines', 0)
            );
    }

    public function test_borrower_sidebar_receives_only_their_unpaid_fine_count(): void
    {
        $borrower = User::factory()->create();
        $otherBorrower = User::factory()->create();
        $category = Category::create(['name' => 'Borrower Fine Badge']);
        $book = Book::create([
            'title' => 'Fine Badge Book',
            'isbn' => 'ISBN-FINE-BADGE',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 3,
            'available_copies' => 3,
        ]);

        foreach ([
            [$borrower, Fine::STATUS_UNPAID],
            [$borrower, Fine::STATUS_PAID],
            [$otherBorrower, Fine::STATUS_UNPAID],
        ] as $index => [$fineOwner, $status]) {
            $borrowing = Borrowing::create([
                'user_id' => $fineOwner->id,
                'book_id' => $book->id,
                'status' => Borrowing::STATUS_RETURNED,
                'return_status' => Borrowing::RETURN_CONFIRMED,
                'requested_at' => now()->subDays($index + 1),
            ]);
            Fine::create([
                'borrowing_id' => $borrowing->id,
                'user_id' => $fineOwner->id,
                'overdue_days' => 1,
                'amount' => 5,
                'status' => $status,
            ]);
        }

        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('unpaidFinesCount', 1));
    }

    public function test_borrowers_do_not_receive_admin_sidebar_counts(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('adminSidebarCounts', null));
    }

    public function test_charge_count_event_uses_the_private_admin_channel(): void
    {
        $event = new AdminSidebarCountsChanged('charge_paid');

        $this->assertSame('private-admin', $event->broadcastOn()[0]->name);
        $this->assertSame('admin.sidebar.counts.changed', $event->broadcastAs());
    }

    public function test_only_active_administrators_can_authorize_the_admin_channel(): void
    {
        $authorizeAdminChannel = Broadcast::getChannels()['admin'];

        $this->assertTrue($authorizeAdminChannel(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true])));
        $this->assertFalse($authorizeAdminChannel(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => false])));
        $this->assertFalse($authorizeAdminChannel(User::factory()->create()));
    }
}
