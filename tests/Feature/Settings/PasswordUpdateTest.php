<?php

namespace Tests\Feature\Settings;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/password');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => Notification::TYPE_SECURITY_PASSWORD_CHANGED,
            'message' => 'Your account password was successfully changed.',
        ]);
        $this->get('/borrower/notifications')
            ->assertInertia(fn ($page) => $page->where('notifications.data.0.message', 'Your account password was successfully changed.'));
    }

    public function test_correct_password_must_be_provided_to_update_password()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/settings/password');

        $this->assertSame(0, Notification::where('user_id', $user->id)->count());
    }

    public function test_new_password_cannot_repeat_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/settings/password')
            ->put('/settings/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect('/settings/password')
            ->assertSessionHasErrors('password');

        $this->assertSame(0, Notification::where('user_id', $user->id)->count());
    }

    public function test_borrower_must_change_an_administrator_issued_temporary_password(): void
    {
        $temporaryPassword = 'Temp-Password-92';
        $borrower = User::factory()->create([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
        ]);

        $this->post('/login', [
            'email' => $borrower->email,
            'password' => $temporaryPassword,
        ])->assertRedirect('/settings/password');

        $this->assertAuthenticatedAs($borrower);
        $this->get('/borrower/dashboard')->assertRedirect('/settings/password');

        $this->from('/settings/password')->put('/settings/password', [
            'current_password' => $temporaryPassword,
            'password' => 'Replacement-Password-93',
            'password_confirmation' => 'Replacement-Password-93',
        ])->assertRedirect('/settings/password')->assertSessionHas('success', 'Password updated successfully.');

        $this->assertFalse($borrower->fresh()->must_change_password);
        $this->assertTrue(Hash::check('Replacement-Password-93', $borrower->fresh()->password));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => Notification::TYPE_SECURITY_PASSWORD_CHANGED,
            'message' => 'Your account password was successfully changed.',
        ]);
    }
}
