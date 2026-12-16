<?php

namespace Tests\Feature\Settings;

use App\Models\Book;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/settings/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/settings/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_admin_can_upload_a_profile_photo_and_update_profile_information(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->post(route('profile.update'), [
                '_method' => 'PATCH',
                'name' => 'Library Admin',
                'email' => $admin->email,
                'avatar' => UploadedFile::fake()->createWithContent(
                    'admin.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                ),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Profile information updated successfully.');

        $admin->refresh();
        Storage::disk('public')->assertExists($admin->profile_photo_path);
        $this->assertSame('Library Admin', $admin->name);
        $this->assertSame(Storage::disk('public')->url($admin->profile_photo_path), $admin->avatar);

        $this->get(route('profile.edit'))
            ->assertInertia(fn ($page) => $page->where('auth.user.avatar', $admin->avatar));
    }

    public function test_user_can_replace_and_remove_their_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $oldPhotoPath = 'profile-photos/old-photo.png';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $user->profile_photo_path = $oldPhotoPath;
        $user->save();

        $this->actingAs($user)
            ->post(route('profile.update'), [
                '_method' => 'PATCH',
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->createWithContent(
                    'new-photo.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                ),
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        Storage::disk('public')->assertMissing($oldPhotoPath);
        Storage::disk('public')->assertExists($user->profile_photo_path);
        $newPhotoPath = $user->profile_photo_path;

        $this->post(route('profile.update'), [
            '_method' => 'PATCH',
            'name' => $user->name,
            'email' => $user->email,
            'remove_avatar' => true,
        ])->assertRedirect(route('profile.edit'));

        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing($newPhotoPath);
    }

    public function test_profile_photo_upload_rejects_unsupported_and_oversized_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->from(route('profile.edit'))
            ->post(route('profile.update'), [
                '_method' => 'PATCH',
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->create('avatar.svg', 100, 'image/svg+xml'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('avatar');

        $this->from(route('profile.edit'))
            ->post(route('profile.update'), [
                '_method' => 'PATCH',
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->createWithContent(
                    'large-avatar.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=').str_repeat('a', 2049 * 1024)
                ),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('avatar');
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/settings/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/settings/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your account has been successfully deleted.');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_admin_cannot_delete_their_account(): void
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertForbidden();

        $this->assertNotNull($admin->fresh());
    }

    public function test_borrower_cannot_delete_account_with_an_unresolved_issued_book(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Deletion Block']);
        $book = Book::create([
            'title' => 'Unreturned Book',
            'isbn' => 'ISBN-DELETE-BLOCK',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 0,
        ]);
        $borrowing = Borrowing::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_APPROVED,
            'requested_at' => now(),
            'borrowed_at' => now(),
            'due_date' => now()->addDays(3),
        ]);

        $this->actingAs($user)
            ->from('/settings/profile')
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect('/settings/profile')
            ->assertSessionHasErrors('account');

        $this->from('/settings/profile')
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect('/settings/profile')
            ->assertSessionHasErrors('account');

        $this->assertNotNull($user->fresh());
        $this->assertSame(Borrowing::STATUS_APPROVED, $borrowing->fresh()->status);
        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_account_deletion_requires_a_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/settings/profile')
            ->delete('/settings/profile', ['password' => ''])
            ->assertRedirect('/settings/profile')
            ->assertSessionHasErrors('password');

        $this->assertNotNull($user->fresh());
    }

    public function test_account_deletion_keeps_history_and_financial_records_and_closes_pending_requests(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Deletion History']);
        $book = Book::create([
            'title' => 'Previously Returned Book',
            'isbn' => 'ISBN-DELETE-HISTORY',
            'author' => 'Author',
            'category_id' => $category->id,
            'total_copies' => 1,
            'available_copies' => 1,
        ]);
        $returned = Borrowing::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_RETURNED,
            'requested_at' => now()->subDays(3),
            'borrowed_at' => now()->subDays(2),
            'returned_at' => now()->subDay(),
            'condition' => Borrowing::CONDITION_DAMAGED,
        ]);
        $pending = Borrowing::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);
        $fine = Fine::create([
            'borrowing_id' => $returned->id,
            'user_id' => $user->id,
            'overdue_days' => 2,
            'amount' => 10,
            'status' => Fine::STATUS_UNPAID,
        ]);
        $charge = BookCharge::create([
            'borrowing_id' => $returned->id,
            'user_id' => $user->id,
            'book_id' => $book->id,
            'charge_type' => BookCharge::TYPE_DAMAGE,
            'amount' => 25,
            'reason' => 'Damaged cover',
            'status' => BookCharge::STATUS_UNPAID,
        ]);

        $this->actingAs($user)
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your account has been successfully deleted.');

        $this->assertGuest();
        $this->assertDatabaseHas('borrowings', [
            'id' => $returned->id,
            'user_id' => null,
            'borrower_name' => $user->name,
            'borrower_email' => $user->email,
            'condition' => Borrowing::CONDITION_DAMAGED,
        ]);
        $this->assertDatabaseHas('borrowings', [
            'id' => $pending->id,
            'user_id' => null,
            'status' => Borrowing::STATUS_REJECTED,
        ]);
        $this->assertStringContainsString('request had not been issued', $pending->fresh()->inspection_notes);
        $this->assertDatabaseHas('fines', ['id' => $fine->id, 'user_id' => null, 'amount' => 10]);
        $this->assertDatabaseHas('book_charges', ['id' => $charge->id, 'user_id' => null, 'amount' => 25]);
    }

    public function test_second_deletion_request_is_rejected_after_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect(route('login'));

        $this->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/settings/profile')
            ->delete('/settings/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/settings/profile');

        $this->assertNotNull($user->fresh());
    }
}
