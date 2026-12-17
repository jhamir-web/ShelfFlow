<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class BookManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_borrowers_cannot_access_book_management_routes(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/admin/books')
            ->assertForbidden();

        $this->actingAs($borrower)
            ->post('/admin/books', [])
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_books_with_cover_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Technology']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $cover = UploadedFile::fake()->createWithContent('cover.png', $pngBytes);

        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Clean Code',
                'isbn' => '978-0132350884',
                'author' => 'Robert C. Martin',
                'publisher' => 'Prentice Hall',
                'publication_year' => 2008,
                'category_id' => $category->id,
                'total_copies' => 5,
                'available_copies' => 5,
                'cover_image' => $cover,
            ])
            ->assertRedirect();

        $book = Book::where('isbn', '978-0132350884')->firstOrFail();
        $originalCoverPath = $book->cover_image;
        $this->assertSame($category->id, $book->category->id);
        $this->assertSame('image/png', $book->cover_image_mime);
        $this->assertNull($book->cover_image_data);
        $this->assertStringContainsString('/storage/book-covers/', $book->cover_url);
        Storage::disk('public')->assertExists($book->cover_image);
        $this->assertSame(Storage::disk('public')->url($book->cover_image), $book->cover_url);

        $this->actingAs($admin)
            ->get("/books/{$book->id}/cover")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $newCover = UploadedFile::fake()->createWithContent('new-cover.png', $pngBytes);

        $this->actingAs($admin)
            ->put("/admin/books/{$book->id}", [
                'title' => 'Clean Code (2nd Ed)',
                'isbn' => '978-0132350884',
                'author' => 'Robert C. Martin',
                'category_id' => $category->id,
                'total_copies' => 6,
                'available_copies' => 4,
                'cover_image' => $newCover,
            ])
            ->assertRedirect();

        $book->refresh();
        $this->assertSame('Clean Code (2nd Ed)', $book->title);
        $this->assertSame('image/png', $book->cover_image_mime);
        $this->assertNull($book->cover_image_data);
        Storage::disk('public')->assertMissing($originalCoverPath);
        Storage::disk('public')->assertExists($book->cover_image);

        $coverPath = $book->cover_image;
        $this->actingAs($admin)
            ->delete("/admin/books/{$book->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('public')->assertMissing($coverPath);
    }

    public function test_invalid_cover_format_and_oversized_file_are_rejected_and_missing_cover_returns_404(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Tech']);

        $bookWithoutCover = Book::create([
            'title' => 'No Cover Book',
            'isbn' => '978-0000000999',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
        ]);

        $this->actingAs($admin)
            ->get("/books/{$bookWithoutCover->id}/cover")
            ->assertNotFound();

        $pdfFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Bad Cover',
                'isbn' => '978-0000000888',
                'author' => 'Author',
                'category_id' => $category->id,
                'total_copies' => 1,
                'available_copies' => 1,
                'cover_image' => $pdfFile,
            ])
            ->assertSessionHasErrors('cover_image');

        $oversized = UploadedFile::fake()->create('huge.png', 6000, 'image/png');
        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Huge Cover',
                'isbn' => '978-0000000777',
                'author' => 'Author',
                'category_id' => $category->id,
                'total_copies' => 1,
                'available_copies' => 1,
                'cover_image' => $oversized,
            ])
            ->assertSessionHasErrors('cover_image');
    }

    public function test_admin_can_upload_a_cover_over_four_megabytes_without_storing_it_in_mysql(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Large Covers']);
        $coverBytes = $this->pngWithAncillaryData(4 * 1024 * 1024 + 500 * 1024);

        $this->assertGreaterThan(4 * 1024 * 1024, strlen($coverBytes));
        $this->assertLessThanOrEqual(5 * 1024 * 1024, strlen($coverBytes));

        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Large Cover Upload',
                'isbn' => '978-0000000666',
                'author' => 'Author',
                'category_id' => $category->id,
                'total_copies' => 1,
                'available_copies' => 1,
                'cover_image' => UploadedFile::fake()->createWithContent('large-cover.png', $coverBytes),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book added successfully.');

        $book = Book::where('isbn', '978-0000000666')->firstOrFail();
        $this->assertNull($book->cover_image_data);
        $this->assertSame(strlen($coverBytes), Storage::disk('public')->size($book->cover_image));
    }

    public function test_admin_can_remove_a_cover_and_the_file_is_deleted(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Cover Removal']);
        $coverPath = 'book-covers/remove-me.png';
        Storage::disk('public')->put($coverPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $book = Book::create([
            'title' => 'Remove Cover',
            'isbn' => '978-0000000555',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
            'cover_image' => $coverPath,
            'cover_image_mime' => 'image/png',
        ]);

        $this->actingAs($admin)
            ->put("/admin/books/{$book->id}", [
                'title' => $book->title,
                'isbn' => $book->isbn,
                'author' => $book->author,
                'category_id' => $category->id,
                'total_copies' => 1,
                'available_copies' => 1,
                'remove_cover_image' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book updated successfully.');

        $book->refresh();
        $this->assertNull($book->cover_image);
        $this->assertNull($book->cover_image_mime);
        $this->assertNull($book->cover_image_data);
        $this->assertNull($book->cover_url);
        Storage::disk('public')->assertMissing($coverPath);
    }

    public function test_legacy_cover_route_continues_to_serve_database_images(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Legacy Route']);
        $coverBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $book = Book::create([
            'title' => 'Legacy Route Cover',
            'isbn' => '978-0000000123',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
            'cover_image_mime' => 'image/png',
            'cover_image_data' => $coverBytes,
        ]);

        $response = $this->actingAs($admin)->get("/books/{$book->id}/cover");

        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($coverBytes, $response->getContent());
    }

    public function test_storage_cover_urls_are_shared_by_admin_dashboard_and_borrower_catalog(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Storage Covers']);
        $coverPath = 'book-covers/shared-cover.png';
        Storage::disk('public')->put($coverPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $book = Book::create([
            'title' => 'Shared Storage Cover',
            'isbn' => '978-0000000222',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
            'cover_image' => $coverPath,
            'cover_image_mime' => 'image/png',
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);
        $expectedUrl = '/storage/'.$coverPath;
        $this->assertSame($expectedUrl, $book->cover_url);

        $this->actingAs($admin)
            ->get('/admin/books')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('books.data.0.cover_url', $expectedUrl)
            );

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('popularBooks.0.cover_url', $expectedUrl)
                ->where('recentTransactions.0.book.cover_url', $expectedUrl)
            );

        $this->actingAs($borrower)
            ->get('/borrower/books')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('books.data.0.cover_url', $expectedUrl)
            );
    }

    public function test_failed_cover_upload_returns_a_friendly_error_and_removes_the_partial_file(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Failed Upload']);

        Book::creating(function (Book $book) {
            if ($book->isbn === '978-0000000111') {
                throw new RuntimeException('SQLSTATE internal connection details');
            }
        });

        $this->from('/admin/books')
            ->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Failed Cover Upload',
                'isbn' => '978-0000000111',
                'author' => 'Author',
                'category_id' => $category->id,
                'total_copies' => 1,
                'available_copies' => 1,
                'cover_image' => UploadedFile::fake()->createWithContent(
                    'cover.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                ),
            ])
            ->assertRedirect('/admin/books')
            ->assertSessionHas('error', 'Unable to upload the book cover. Please check the image and try again.')
            ->assertDontSee('SQLSTATE');

        $this->assertDatabaseMissing('books', ['isbn' => '978-0000000111']);
        $this->assertCount(0, Storage::disk('public')->allFiles('book-covers'));
    }

    public function test_legacy_cover_migration_is_repeatable_and_keeps_database_copies(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Legacy Covers']);
        $coverBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $book = Book::create([
            'title' => 'Legacy Cover',
            'isbn' => '978-0000000444',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
            'cover_image_mime' => 'image/png',
            'cover_image_data' => $coverBytes,
        ]);

        $this->assertSame(0, Artisan::call('app:migrate-book-covers-to-storage', ['--dry-run' => true]));
        $book->refresh();
        $this->assertNull($book->cover_image);

        $this->assertSame(0, Artisan::call('app:migrate-book-covers-to-storage'));
        $book->refresh();
        $this->assertStringStartsWith('book-covers/'.$book->id.'-', $book->cover_image);
        $this->assertSame($coverBytes, $book->cover_image_data);
        $this->assertSame($coverBytes, Storage::disk('public')->get($book->cover_image));

        $this->assertSame(0, Artisan::call('app:migrate-book-covers-to-storage'));
        $this->assertCount(1, Storage::disk('public')->allFiles('book-covers'));
    }

    public function test_cover_rollback_command_restores_blob_data_from_public_storage(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Rollback Covers']);
        $coverBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $coverPath = 'book-covers/rollback.png';
        Storage::disk('public')->put($coverPath, $coverBytes);
        $book = Book::create([
            'title' => 'Rollback Cover',
            'isbn' => '978-0000000333',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
            'cover_image' => $coverPath,
            'cover_image_mime' => 'image/png',
        ]);

        $this->assertSame(0, Artisan::call('app:restore-book-cover-blobs', ['--dry-run' => true]));
        $book->refresh();
        $this->assertNull($book->cover_image_data);

        $this->assertSame(0, Artisan::call('app:restore-book-cover-blobs'));
        $book->refresh();
        $this->assertSame($coverBytes, $book->cover_image_data);
        Storage::disk('public')->assertExists($coverPath);
    }

    public function test_unexpected_errors_use_safe_messages_for_browser_and_json_requests(): void
    {
        Route::middleware('web')->get('/_test/unexpected-error', function () {
            throw new RuntimeException('SELECT secret FROM private_table');
        });

        $this->get('/_test/unexpected-error')
            ->assertStatus(500)
            ->assertInertia(fn ($page) => $page
                ->component('errors/Show')
                ->where('status', 500)
                ->where('message', 'Something went wrong. Please try again.')
            )
            ->assertDontSee('SELECT secret');

        Route::middleware('web')->get('/_test/unexpected-json-error', function () {
            throw new RuntimeException('SQLSTATE internal connection details');
        });

        $this->getJson('/_test/unexpected-json-error')
            ->assertStatus(500)
            ->assertExactJson(['message' => 'Something went wrong. Please try again.'])
            ->assertDontSee('SQLSTATE');
    }

    private function pngWithAncillaryData(int $targetBytes): string
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $payload = "Description\0".str_repeat('x', $targetBytes - strlen($png) - 25);
        $type = 'tEXt';
        $chunk = pack('N', strlen($payload)).$type.$payload.pack('N', crc32($type.$payload));

        return substr($png, 0, -12).$chunk.substr($png, -12);
    }

    public function test_book_validation_enforces_unique_isbn_and_copy_limits(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Science']);

        Book::create([
            'title' => 'Existing Book',
            'isbn' => '111-222-333',
            'author' => 'Author A',
            'category_id' => $category->id,
            'total_copies' => 3,
            'available_copies' => 3,
        ]);

        // Duplicate ISBN
        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Another Book',
                'isbn' => '111-222-333',
                'author' => 'Author B',
                'category_id' => $category->id,
                'total_copies' => 2,
                'available_copies' => 2,
            ])
            ->assertSessionHasErrors('isbn');

        // available_copies > total_copies
        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Invalid Copies',
                'isbn' => '999-888-777',
                'author' => 'Author C',
                'category_id' => $category->id,
                'total_copies' => 2,
                'available_copies' => 5,
            ])
            ->assertSessionHasErrors('available_copies');

        // Negative available_copies
        $this->actingAs($admin)
            ->post('/admin/books', [
                'title' => 'Negative Copies',
                'isbn' => '999-888-778',
                'author' => 'Author C',
                'category_id' => $category->id,
                'total_copies' => 2,
                'available_copies' => -1,
            ])
            ->assertSessionHasErrors('available_copies');
    }

    public function test_book_search_and_filtering_work(): void
    {
        $admin = $this->createAdmin();
        $catA = Category::create(['name' => 'Fiction']);
        $catB = Category::create(['name' => 'History']);

        Book::create([
            'title' => 'Dune',
            'isbn' => '100-1',
            'author' => 'Frank Herbert',
            'category_id' => $catA->id,
            'total_copies' => 3,
            'available_copies' => 2,
        ]);

        Book::create([
            'title' => 'Sapiens',
            'isbn' => '200-2',
            'author' => 'Yuval Noah Harari',
            'category_id' => $catB->id,
            'total_copies' => 2,
            'available_copies' => 0,
        ]);

        $this->actingAs($admin)
            ->get('/admin/books?search=Dune')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Dune')
            );

        $this->actingAs($admin)
            ->get("/admin/books?category_id={$catB->id}&availability=unavailable")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Sapiens')
            );
    }

    public function test_inventory_summary_uses_all_books_and_active_borrowing_records(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Fiction']);

        $availableBook = Book::create([
            'title' => 'Dune',
            'isbn' => '100-1',
            'author' => 'Frank Herbert',
            'category_id' => $category->id,
            'total_copies' => 5,
            'available_copies' => 3,
        ]);
        $outOfStockBook = Book::create([
            'title' => 'Foundation',
            'isbn' => '100-2',
            'author' => 'Isaac Asimov',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 0,
        ]);

        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $availableBook->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
            'borrowed_at' => now(),
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $outOfStockBook->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);
        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $outOfStockBook->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now(),
            'returned_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/books?availability=available')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('inventory.total_titles', 2)
                ->where('inventory.available_copies', 3)
                ->where('inventory.borrowed_copies', 1)
                ->where('inventory.out_of_stock_titles', 1)
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Dune')
            );
    }

    public function test_book_with_active_borrowings_is_archived_instead_of_deleted(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Reference']);
        $book = Book::create([
            'title' => 'Algorithms',
            'isbn' => '300-3',
            'author' => 'CLRS',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 1,
        ]);

        Borrowing::create([
            'user_id' => $admin->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete("/admin/books/{$book->id}")
            ->assertSessionHas('success', 'Book archived from the active catalog. Borrowing and payment history was preserved.');

        $this->assertNotNull($book->fresh()->archived_at);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
        $this->assertDatabaseHas('borrowings', [
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
        ]);
    }

    public function test_book_with_returned_history_is_archived_hidden_from_borrowers_and_restorable(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Reference']);
        $book = Book::create([
            'title' => 'History Preserved',
            'isbn' => '300-4',
            'author' => 'CLRS',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        Borrowing::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now()->subDays(5),
            'borrowed_at' => now()->subDays(5),
            'returned_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->delete("/admin/books/{$book->id}")
            ->assertRedirect();

        $this->assertNotNull($book->fresh()->archived_at);
        $this->assertDatabaseHas('borrowings', [
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
        ]);

        $this->actingAs($borrower)
            ->get('/borrower/books')
            ->assertInertia(fn ($page) => $page->has('books.data', 0));
        $this->actingAs($borrower)
            ->get('/borrower/history')
            ->assertInertia(fn ($page) => $page
                ->where('borrowings.data.0.book.title', 'History Preserved')
            );
        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertSessionHasErrors('borrow');

        $this->actingAs($admin)
            ->get('/admin/books?archived=archived')
            ->assertInertia(fn ($page) => $page
                ->has('books.data', 1)
                ->where('books.data.0.title', 'History Preserved')
            );

        $this->actingAs($admin)
            ->post("/admin/books/{$book->id}/restore")
            ->assertRedirect();

        $this->assertNull($book->fresh()->archived_at);
        $this->actingAs($borrower)
            ->get('/borrower/books')
            ->assertInertia(fn ($page) => $page
                ->has('books.data', 1)
                ->where('books.data.0.title', 'History Preserved')
            );
    }
}
