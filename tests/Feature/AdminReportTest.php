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
                ->has('transactions.data', 1)
            );

        // Date range excluding Dec 10
        $this->actingAs($admin)
            ->get('/admin/reports?start_date=2026-12-12&end_date=2026-12-14')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summary.totalRequests', 0)
                ->has('transactions.data', 0)
            );
    }

    public function test_admin_can_preview_the_selected_filtered_report(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Preview']);
        $book = Book::create([
            'title' => 'Preview Book',
            'isbn' => 'ISBN-PREVIEW-1',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => '2026-12-10 10:00:00',
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => '2026-12-12 10:00:00',
        ]);

        $this->actingAs($admin)
            ->getJson('/admin/reports/preview?type=borrowings&start_date=2026-12-10&end_date=2026-12-10')
            ->assertOk()
            ->assertJsonPath('title', 'Borrowing Transactions')
            ->assertJsonPath('previewLimit', 50)
            ->assertJsonPath('rows.0.2', 'Preview Book')
            ->assertJsonCount(1, 'rows');

        $this->actingAs($borrower)
            ->getJson('/admin/reports/preview?type=borrowings')
            ->assertForbidden();
    }

    public function test_admin_report_exports_csv_xlsx_and_pdf_with_date_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Export']);
        $book = Book::create([
            'title' => 'Filtered Export Book',
            'isbn' => 'ISBN-EXPORT-1',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => '2026-12-12 10:00:00',
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => '2026-12-10 10:00:00',
        ]);
        $damagedBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'condition' => Borrowing::CONDITION_DAMAGED,
            'inspection_notes' => 'Worn cover',
            'requested_at' => '2026-12-10 10:00:00',
            'returned_at' => '2026-12-10 12:00:00',
        ]);
        $charge = BookCharge::create([
            'borrowing_id' => $damagedBorrowing->id,
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'charge_type' => BookCharge::TYPE_DAMAGE,
            'amount' => 80,
            'reason' => 'Worn cover',
            'status' => BookCharge::STATUS_UNPAID,
        ]);

        $url = '/admin/reports/export?type=borrowings&start_date=2026-12-10&end_date=2026-12-10';
        $csv = $this->actingAs($admin)->get($url.'&format=csv')->assertOk();
        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('Borrowing Transactions', $csvContent);
        $this->assertStringContainsString('Filtered Export Book', $csvContent);
        $this->assertStringNotContainsString('2026-12-12', $csvContent);

        foreach (['returned', 'damaged-lost', 'charges', 'outstanding'] as $type) {
            $categoryCsv = $this->actingAs($admin)
                ->get("/admin/reports/export?type={$type}&format=csv")
                ->assertOk()
                ->streamedContent();
            $this->assertStringContainsString('Filtered Export Book', $categoryCsv);
        }

        $this->actingAs($admin)
            ->post("/admin/charges/{$charge->id}/pay")
            ->assertRedirect();
        $paymentsCsv = $this->actingAs($admin)
            ->get('/admin/reports/export?type=payments&format=csv')
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString($charge->fresh()->payment->receipt_number, $paymentsCsv);

        $xlsx = $this->actingAs($admin)->get($url.'&format=xlsx')->assertOk();
        $xlsxFile = $xlsx->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', file_get_contents($xlsxFile));
        $archive = new \ZipArchive;
        $this->assertTrue($archive->open($xlsxFile) === true);
        $this->assertNotFalse($archive->locateName('xl/worksheets/sheet1.xml'));
        $this->assertStringContainsString('Filtered Export Book', $archive->getFromName('xl/worksheets/sheet1.xml'));
        $archive->close();
        unlink($xlsxFile);

        $pdf = $this->actingAs($admin)->get($url.'&format=pdf')->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $borrowerResponse = $this->actingAs($borrower)
            ->get('/admin/reports/export?type=borrowings&format=csv');
        $borrowerResponse->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/reports/export?type=invalid&format=csv')
            ->assertSessionHasErrors('type');
    }
}
