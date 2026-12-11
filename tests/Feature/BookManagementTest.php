<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
        $this->assertSame($category->id, $book->category->id);
        $this->assertNotNull($book->cover_image);
        Storage::disk('public')->assertExists($book->cover_image);

        $oldCover = $book->cover_image;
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
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($book->cover_image);

        $this->actingAs($admin)
            ->delete("/admin/books/{$book->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('public')->assertMissing($book->cover_image);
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

    public function test_book_with_active_borrowings_cannot_be_deleted(): void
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

        Schema::create('borrowings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id');
            $table->string('status');
        });

        DB::table('borrowings')->insert([
            'book_id' => $book->id,
            'status' => 'borrowed',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/books/{$book->id}")
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
