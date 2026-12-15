<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_borrowers_cannot_access_category_management_routes(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/admin/categories')
            ->assertForbidden();

        $this->actingAs($borrower)
            ->post('/admin/categories', ['name' => 'Fiction'])
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_categories(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/admin/categories')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Science Fiction',
                'description' => 'Sci-fi novels',
            ])
            ->assertRedirect();

        $category = Category::where('name', 'Science Fiction')->firstOrFail();
        $this->assertSame('Sci-fi novels', $category->description);

        $this->actingAs($admin)
            ->put("/admin/categories/{$category->id}", [
                'name' => 'Sci-Fi',
                'description' => 'Updated description',
            ])
            ->assertRedirect();

        $category->refresh();
        $this->assertSame('Sci-Fi', $category->name);

        $this->actingAs($admin)
            ->delete("/admin/categories/{$category->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_name_is_required_and_must_be_unique(): void
    {
        $admin = $this->createAdmin();
        Category::create(['name' => 'History']);

        $this->actingAs($admin)
            ->post('/admin/categories', ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post('/admin/categories', ['name' => 'History'])
            ->assertSessionHasErrors('name');
    }

    public function test_category_names_ignore_case_and_surrounding_whitespace_on_create_and_update(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post('/admin/categories', ['name' => '  Science  '])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category = Category::where('normalized_name', 'science')->firstOrFail();
        $this->assertSame('Science', $category->name);

        foreach (['science', ' Science '] as $duplicateName) {
            $this->actingAs($admin)
                ->post('/admin/categories', ['name' => $duplicateName])
                ->assertSessionHasErrors('name');
        }

        $this->actingAs($admin)
            ->put("/admin/categories/{$category->id}", ['name' => '  SCIENCE  '])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $other = Category::create(['name' => 'History']);
        $this->actingAs($admin)
            ->put("/admin/categories/{$other->id}", ['name' => ' sCiEnCe '])
            ->assertSessionHasErrors('name');

        $this->assertSame('History', $other->fresh()->name);
    }

    public function test_database_rejects_duplicate_normalized_category_names(): void
    {
        Category::create(['name' => 'Science']);

        $this->expectException(QueryException::class);

        DB::table('categories')->insert([
            'name' => 'SCIENCE',
            'normalized_name' => 'science',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_category_assigned_to_existing_books_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Reference']);

        Book::create([
            'title' => 'Encyclopedia',
            'isbn' => '978-0000000001',
            'author' => 'Editorial Board',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/categories/{$category->id}")
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
