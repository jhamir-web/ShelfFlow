<?php

namespace Tests\Feature;

use App\Events\BookChargePaymentConfirmed;
use App\Models\Book;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\BorrowingInspectionImage;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookChargeTest extends TestCase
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

    public function test_good_return_restores_copy_and_creates_no_charge(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book = $this->createBook(2, 1);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(2),
            'borrowed_at' => now()->subDays(2),
            'due_date' => now()->addDay(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/returns/{$borrowing->id}/confirm", ['condition' => 'good'])
            ->assertRedirect();

        $this->assertSame(2, $book->fresh()->available_copies);
        $this->assertSame(Borrowing::CONDITION_GOOD, $borrowing->fresh()->condition);
        $this->assertDatabaseCount('book_charges', 0);
    }

    public function test_damaged_and_lost_returns_do_not_restore_copy_and_create_charges(): void
    {
        Storage::fake('local');

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $book1 = $this->createBook(2, 1);
        $book2 = $this->createBook(2, 1);

        $b1 = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book1->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(2),
            'borrowed_at' => now()->subDays(2),
            'due_date' => now()->addDay(),
        ]);

        $b2 = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book2->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now()->subDays(2),
            'borrowed_at' => now()->subDays(2),
            'due_date' => now()->addDay(),
        ]);

        // Damaged
        $this->actingAs($admin)
            ->post("/admin/returns/{$b1->id}/confirm", [
                'condition' => 'damaged',
                'penalty_amount' => 150,
                'reason' => 'Water damaged pages',
                'photos' => [UploadedFile::fake()->createWithContent(
                    'damage.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                )],
            ])
            ->assertRedirect();

        $this->assertSame(1, $book1->fresh()->available_copies);
        $image = BorrowingInspectionImage::where('borrowing_id', $b1->id)->firstOrFail();
        Storage::disk('local')->assertExists($image->path);
        $imageUrl = route('borrowings.inspection-images.show', $image);
        $this->actingAs($admin)->get($imageUrl)->assertOk();
        $this->actingAs($borrower)->get($imageUrl)->assertOk();
        $this->actingAs(User::factory()->create())->get($imageUrl)->assertForbidden();
        $this->actingAs($admin)
            ->get('/admin/returns?filter=confirmed')
            ->assertInertia(fn ($page) => $page->where('borrowings.data.0.inspection_image_urls.0', $imageUrl));
        $this->assertDatabaseHas('book_charges', [
            'borrowing_id' => $b1->id,
            'charge_type' => BookCharge::TYPE_DAMAGE,
            'amount' => 150.00,
            'status' => BookCharge::STATUS_UNPAID,
        ]);

        // Duplicate confirmation blocked
        $this->actingAs($admin)
            ->post("/admin/returns/{$b1->id}/confirm", [
                'condition' => 'damaged',
                'penalty_amount' => 150,
                'reason' => 'Water damaged pages',
                'photos' => [UploadedFile::fake()->createWithContent(
                    'damage.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                )],
            ])
            ->assertSessionHasErrors('return');
        $this->assertDatabaseCount('book_charges', 1);

        // Lost
        $this->actingAs($admin)
            ->post("/admin/returns/{$b2->id}/confirm", [
                'condition' => 'lost',
                'penalty_amount' => 500,
                'reason' => 'Lost by borrower',
            ])
            ->assertRedirect();

        $this->assertSame(1, $book2->fresh()->available_copies);
        $this->assertDatabaseHas('book_charges', [
            'borrowing_id' => $b2->id,
            'charge_type' => BookCharge::TYPE_LOST,
            'amount' => 500.00,
            'status' => BookCharge::STATUS_UNPAID,
        ]);
    }

    public function test_damaged_returns_require_valid_photos_but_good_returns_do_not(): void
    {
        Storage::fake('local');

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $damagedBook = $this->createBook(2, 1);
        $goodBook = $this->createBook(2, 1);
        $damagedBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $damagedBook->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
        ]);
        $goodBorrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $goodBook->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/returns/{$damagedBorrowing->id}/confirm", [
                'condition' => 'damaged',
                'penalty_amount' => 50,
                'reason' => 'Scratched cover',
            ])
            ->assertSessionHasErrors('photos');

        $this->actingAs($admin)
            ->post("/admin/returns/{$damagedBorrowing->id}/confirm", [
                'condition' => 'damaged',
                'penalty_amount' => 50,
                'reason' => 'Scratched cover',
                'photos' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
            ])
            ->assertSessionHasErrors('photos.0');

        $this->actingAs($admin)
            ->post("/admin/returns/{$goodBorrowing->id}/confirm", ['condition' => 'good'])
            ->assertRedirect();

        $this->assertSame(Borrowing::STATUS_APPROVED, $damagedBorrowing->fresh()->status);
        $this->assertSame(Borrowing::STATUS_RETURNED, $goodBorrowing->fresh()->status);
        $this->assertDatabaseCount('borrowing_inspection_images', 0);
    }

    public function test_unpaid_charge_blocks_borrowing_and_payment_restores_eligibility(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $otherBorrower = User::factory()->create();
        $book = $this->createBook(2, 1);
        $newBook = $this->createBook(2, 2);

        $borrowing = Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'return_status' => Borrowing::RETURN_CONFIRMED,
            'condition' => Borrowing::CONDITION_DAMAGED,
            'requested_at' => now()->subDays(5),
        ]);

        $charge = BookCharge::create([
            'borrowing_id' => $borrowing->id,
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'charge_type' => BookCharge::TYPE_DAMAGE,
            'amount' => 200.00,
            'reason' => 'Torn cover',
            'status' => BookCharge::STATUS_UNPAID,
            'recorded_by' => $admin->id,
        ]);

        // Unpaid charge blocks borrowing
        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $newBook->id])
            ->assertSessionHasErrors('borrow');

        // Borrower data isolation
        $this->actingAs($otherBorrower)
            ->get('/borrower/charges')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('charges.data', 0));

        $this->actingAs($borrower)
            ->get('/borrower/charges')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('charges.data', 1));

        // Borrower cannot mark paid
        $this->actingAs($borrower)
            ->post("/admin/charges/{$charge->id}/pay")
            ->assertForbidden();

        // Admin records payment
        Event::fake([BookChargePaymentConfirmed::class]);
        $this->actingAs($admin)
            ->post("/admin/charges/{$charge->id}/pay", ['payment_reference' => 'Cash receipt 842'])
            ->assertRedirect();

        Event::assertDispatched(
            BookChargePaymentConfirmed::class,
            fn ($event) => $event->chargeId === $charge->id
                && $event->borrowerId === $borrower->id
                && $event->broadcastOn()[0]->name === "private-App.Models.User.{$borrower->id}"
                && $event->broadcastWith() === [
                    'activity' => 'book_charge_paid',
                    'charge_id' => $charge->id,
                ],
        );

        $this->assertSame(BookCharge::STATUS_PAID, $charge->fresh()->status);
        $this->assertDatabaseHas('book_charge_payments', [
            'charge_id' => $charge->id,
            'user_id' => $borrower->id,
            'payment_reference' => 'Cash receipt 842',
            'amount' => '200.00',
        ]);
        $payment = $charge->fresh()->payment;
        $this->assertMatchesRegularExpression('/^SF-\d{8}-\d{6}$/', $payment->receipt_number);

        $this->actingAs($borrower)
            ->get('/borrower/charges')
            ->assertInertia(fn ($page) => $page
                ->where('charges.data.0.payment.receipt_number', $payment->receipt_number)
            );

        $this->actingAs($admin)
            ->get("/admin/charges/{$charge->id}/receipt")
            ->assertOk()
            ->assertSee($payment->receipt_number);
        $pdf = $this->actingAs($admin)->get("/admin/charges/{$charge->id}/receipt/download");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->actingAs($borrower)->get("/borrower/charges/{$charge->id}/receipt")->assertOk();
        $this->actingAs($otherBorrower)->get("/borrower/charges/{$charge->id}/receipt")->assertForbidden();

        // Cannot pay twice
        $this->actingAs($admin)
            ->post("/admin/charges/{$charge->id}/pay")
            ->assertSessionHasErrors('charge');
        $this->assertDatabaseCount('book_charge_payments', 1);

        // Borrowing eligibility restored
        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $newBook->id])
            ->assertRedirect();
    }
}
