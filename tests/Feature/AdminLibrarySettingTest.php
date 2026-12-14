<?php

namespace Tests\Feature;

use App\Models\LibrarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLibrarySettingTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_admin_can_view_and_persist_library_settings(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Settings/Index')
                ->where('settings.borrowing_period_days', LibrarySetting::DEFAULT_BORROWING_PERIOD_DAYS)
                ->where('settings.max_active_borrowings', LibrarySetting::DEFAULT_MAX_ACTIVE_BORROWINGS)
                ->where('settings.fine_rate_per_working_day', LibrarySetting::DEFAULT_FINE_RATE_PER_WORKING_DAY)
            );

        $this->actingAs($admin)
            ->put('/admin/settings', [
                'borrowing_period_days' => 5,
                'max_active_borrowings' => 2,
                'fine_rate_per_working_day' => 7.5,
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('library_settings', [
            'borrowing_period_days' => 5,
            'max_active_borrowings' => 2,
            'fine_rate_per_working_day' => '7.50',
        ]);
    }

    public function test_borrowers_cannot_access_or_update_library_settings(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/admin/settings')
            ->assertForbidden();

        $this->actingAs($borrower)
            ->put('/admin/settings', [
                'borrowing_period_days' => 1,
                'max_active_borrowings' => 1,
                'fine_rate_per_working_day' => 0,
            ])
            ->assertForbidden();
    }

    public function test_library_settings_inputs_are_validated(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from('/admin/settings')
            ->put('/admin/settings', [
                'borrowing_period_days' => 0,
                'max_active_borrowings' => 21,
                'fine_rate_per_working_day' => -1,
            ])
            ->assertSessionHasErrors([
                'borrowing_period_days',
                'max_active_borrowings',
                'fine_rate_per_working_day',
            ]);

        $this->assertDatabaseCount('library_settings', 0);
    }
}
