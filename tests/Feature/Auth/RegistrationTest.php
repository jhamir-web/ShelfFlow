<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_borrower_can_register_with_an_optional_profile_photo(): void
    {
        Storage::fake('public');

        $this->post('/register', [
            'name' => 'Photo Borrower',
            'email' => 'photo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'avatar' => UploadedFile::fake()->createWithContent(
                'borrower.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
            ),
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'photo@example.com')->firstOrFail();
        Storage::disk('public')->assertExists($user->profile_photo_path);
        $this->assertSame(User::ROLE_BORROWER, $user->role);
        $this->assertSame(Storage::disk('public')->url($user->profile_photo_path), $user->avatar);
    }

    public function test_registration_rejects_an_unsupported_profile_photo(): void
    {
        Storage::fake('public');

        $this->from('/register')
            ->post('/register', [
                'name' => 'Photo Borrower',
                'email' => 'photo@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'avatar' => UploadedFile::fake()->create('avatar.svg', 100, 'image/svg+xml'),
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('avatar');

        $this->assertDatabaseMissing('users', ['email' => 'photo@example.com']);
    }
}
