<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_cannot_access_reports(): void
    {
        $this->get('/admin/reports')->assertRedirect('/login');

        $borrower = User::factory()->create();
        $this->actingAs($borrower)->get('/admin/reports')->assertForbidden();
    }

    public function test_admin_reports_displays_accurate_totals_and_date_filtering(): void
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'General']);
        $book = Book::create([
            'title' => 'Domain-Driven Design',
            'isbn' => 'ISBN-DDD',
            'author' => 'Eric Evans',
            'category_id' => $category->id,
            'total_copies' => 4,
            'available_copies' => 3,
        ]);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'condition' => Borrowing::CONDITION_DAMAGED,
            'requested_at' => '2026-12-10 10:00:00',
            'returned_at' => '2026-12-12 10:00:00',
        ]);

        Fine::create([
            'borrowing_id' => $borrowing->id,
            'user_id' => $borrower->id,
            'overdue_days' => 2,
            'amount' => 10.00,
            'status' => Fine::STATUS_PAID,
            'paid_at' => now(),
        ]);

        BookCharge::create([
            'borrowing_id' => $borrowing->id,
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'charge_type' => BookCharge::TYPE_DAMAGE,
            'amount' => 250.00,
            'reason' => 'Damaged spine',
            'status' => BookCharge::STATUS_UNPAID,
        ]);

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Reports/Index')
                ->where('summary.totalRequests', 1)
                ->where('summary.returned', 1)
                ->where('summary.damagedReturns', 1)
                ->where('summary.finesCollected', 10)
                ->where('summary.chargesUnpaid', 250)
                ->where('summary.totalCollected', 10)
                ->where('summary.totalOutstanding', 250)
                ->has('transactions', 1)
            );

        // Date range excluding Dec 10
        $this->actingAs($admin)
            ->get('/admin/reports?start_date=2026-12-12&end_date=2026-12-14')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summary.totalRequests', 0)
                ->has('transactions', 0)
            );
    }
}
