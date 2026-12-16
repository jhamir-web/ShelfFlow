<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BorrowerNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_notifications_are_created_for_borrowing_and_return_events(): void
    {
        Storage::fake('local');

        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'General']);
        $book = Book::create([
            'title' => 'Refactoring',
            'isbn' => 'ISBN-REF',
            'author' => 'Martin Fowler',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        // 1. Borrowing request submitted
        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertRedirect();

        $borrowing = Borrowing::firstOrFail();
        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => 'borrowing_requested',
        ]);

        // 2. Borrowing approved & issued
        $this->actingAs($admin)
            ->post("/admin/borrowings/{$borrowing->id}/approve")
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => 'borrowing_approved',
        ]);

        // 3. Return confirmed with damage charge
        $this->actingAs($admin)
            ->post("/admin/returns/{$borrowing->id}/confirm", [
                'condition' => 'damaged',
                'penalty_amount' => 100,
                'reason' => 'Bent pages',
                'photos' => [UploadedFile::fake()->createWithContent(
                    'damage.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                )],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => 'return_confirmed',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => 'charge_recorded',
        ]);
    }

    public function test_overdue_reminders_do_not_duplicate_and_borrower_can_mark_read(): void
    {
        $borrower = User::factory()->create();
        $otherBorrower = User::factory()->create();
        LibrarySetting::current()->update(['fine_rate_per_working_day' => 12.5]);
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
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now('Asia/Manila')->subDays(5),
            'borrowed_at' => now('Asia/Manila')->subDays(5),
            'due_date' => now('Asia/Manila')->subDays(2),
        ]);

        // The borrowing list should notify the borrower before they return the book.
        $this->actingAs($borrower)->get('/borrower/borrowings')->assertOk();
        $this->actingAs($borrower)->get('/borrower/notifications')->assertOk();
        $this->actingAs($borrower)->get('/borrower/borrowings')->assertOk();

        $this->assertSame(1, Notification::where('user_id', $borrower->id)->where('type', 'overdue')->count());

        $notification = Notification::where('user_id', $borrower->id)->firstOrFail();
        $this->assertStringContainsString('₱12.50 per working day', $notification->message);

        // Other borrower cannot mark it read
        $this->actingAs($otherBorrower)
            ->post("/borrower/notifications/{$notification->id}/read")
            ->assertForbidden();

        // Owner can mark it read
        $this->actingAs($borrower)
            ->post("/borrower/notifications/{$notification->id}/read")
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
