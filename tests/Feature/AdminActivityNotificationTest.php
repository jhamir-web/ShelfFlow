<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $attributes = []): User
    {
        $admin = User::factory()->create($attributes);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_successful_registration_notifies_each_active_admin_once(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();
        $secondAdmin = $this->createAdmin();
        $inactiveAdmin = $this->createAdmin(['is_active' => false]);

        $this->post('/register', [
            'name' => 'New Borrower',
            'email' => 'new.borrower@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/verify-registration');

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });
        $this->post('/verify-registration', ['otp' => $otp])
            ->assertRedirect(route('dashboard', absolute: false));

        $borrower = User::where('email', 'new.borrower@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($borrower);

        foreach ([$admin, $secondAdmin] as $recipient) {
            $this->assertSame(
                1,
                $recipient->notifications()
                    ->where('type', Notification::TYPE_ADMIN_REGISTRATION)
                    ->count()
            );
        }

        $this->assertSame(0, $inactiveAdmin->notifications()->count());

        app(NotificationService::class)->notifyAdmins(
            Notification::TYPE_ADMIN_REGISTRATION,
            'New borrower registered',
            'Duplicate delivery check',
            "registration:{$borrower->id}"
        );

        $this->assertSame(
            1,
            $admin->notifications()
                ->where('type', Notification::TYPE_ADMIN_REGISTRATION)
                ->count()
        );
    }

    public function test_invalid_registration_does_not_notify_admins(): void
    {
        Mail::fake();
        $this->createAdmin();

        $this->post('/register', [
            'name' => 'Invalid Borrower',
            'email' => 'not-an-email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_successful_borrowing_and_return_requests_notify_admins_once(): void
    {
        $admin = $this->createAdmin();
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Fiction']);
        $book = Book::create([
            'title' => 'The Left Hand of Darkness',
            'isbn' => '978-0441478125',
            'author' => 'Ursula K. Le Guin',
            'category_id' => $category->id,
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertRedirect();

        $borrowing = Borrowing::query()->where('user_id', $borrower->id)->firstOrFail();

        $this->assertSame(
            1,
            $admin->notifications()
                ->where('type', Notification::TYPE_ADMIN_BORROWING_REQUEST)
                ->count()
        );
        $this->assertDatabaseHas('notifications', [
            'user_id' => $borrower->id,
            'type' => 'borrowing_requested',
        ]);

        $this->actingAs($borrower)
            ->post('/borrower/borrowings', ['book_id' => $book->id])
            ->assertSessionHasErrors('borrow');

        $this->assertSame(
            1,
            $admin->notifications()
                ->where('type', Notification::TYPE_ADMIN_BORROWING_REQUEST)
                ->count()
        );

        $borrowing->update(['status' => Borrowing::STATUS_APPROVED]);

        $this->actingAs($borrower)
            ->post("/borrower/borrowings/{$borrowing->id}/return-request")
            ->assertRedirect();

        $this->assertSame(
            1,
            $admin->notifications()
                ->where('type', Notification::TYPE_ADMIN_RETURN_REQUEST)
                ->count()
        );

        $this->actingAs($borrower)
            ->post("/borrower/borrowings/{$borrowing->id}/return-request")
            ->assertSessionHasErrors('borrow');

        $this->assertSame(
            1,
            $admin->notifications()
                ->where('type', Notification::TYPE_ADMIN_RETURN_REQUEST)
                ->count()
        );
    }

    public function test_admin_notifications_are_private_track_reads_and_open_their_target_pages(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $borrower = User::factory()->create();
        $service = app(NotificationService::class);

        $service->notifyAdmins(
            Notification::TYPE_ADMIN_REGISTRATION,
            'New borrower registered',
            'A borrower registered.',
            'activity:registration'
        );
        $service->notifyAdmins(
            Notification::TYPE_ADMIN_BORROWING_REQUEST,
            'New borrowing request',
            'A book was requested.',
            'activity:borrowing'
        );
        $service->notifyAdmins(
            Notification::TYPE_ADMIN_RETURN_REQUEST,
            'Return request received',
            'A return was requested.',
            'activity:return'
        );

        $registration = $admin->notifications()
            ->where('type', Notification::TYPE_ADMIN_REGISTRATION)
            ->firstOrFail();
        $borrowing = $admin->notifications()
            ->where('type', Notification::TYPE_ADMIN_BORROWING_REQUEST)
            ->firstOrFail();
        $return = $admin->notifications()
            ->where('type', Notification::TYPE_ADMIN_RETURN_REQUEST)
            ->firstOrFail();
        $otherAdminNotification = $otherAdmin->notifications()->firstOrFail();

        $this->actingAs($borrower)
            ->post(route('admin.notifications.read', $registration->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.notifications.read', $otherAdminNotification->id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertInertia(fn ($page) => $page
                ->where('unreadNotificationsCount', 3)
                ->has('adminNotifications', 3)
            );

        $this->post(route('admin.notifications.read', $registration->id))
            ->assertRedirect();
        $this->assertNotNull($registration->fresh()->read_at);

        $this->get('/admin/dashboard')
            ->assertInertia(fn ($page) => $page->where('unreadNotificationsCount', 2));

        $this->post(route('admin.notifications.open', $registration->id))
            ->assertRedirect(route('admin.borrowers.index', absolute: false));

        $this->post(route('admin.notifications.open', $borrowing->id))
            ->assertRedirect(route('admin.borrowings.index', absolute: false));
        $this->assertNotNull($borrowing->fresh()->read_at);

        $this->post(route('admin.notifications.open', $return->id))
            ->assertRedirect(route('admin.returns.index', absolute: false));
        $this->assertNotNull($return->fresh()->read_at);

        $extra = $service->notify($admin, Notification::TYPE_ADMIN_REGISTRATION, 'Another registration', 'A new account.', 'extra:registration');
        $this->post(route('admin.notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($extra->fresh()->read_at);
        $this->get('/admin/dashboard')
            ->assertInertia(fn ($page) => $page->where('unreadNotificationsCount', 0));
    }
}
