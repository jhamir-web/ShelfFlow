<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    public function test_category_assigned_to_existing_books_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Reference']);

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id');
            $table->string('title');
        });

        DB::table('books')->insert([
            'category_id' => $category->id,
            'title' => 'Encyclopedia',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/categories/{$category->id}")
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
