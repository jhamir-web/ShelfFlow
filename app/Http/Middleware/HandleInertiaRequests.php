<?php

namespace App\Http\Middleware;

use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Notification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $user = $request->user();
        $unreadNotificationsCount = 0;
        $adminNotifications = [];
        $unpaidFinesCount = $user && $user->isBorrower()
            ? fn () => $user->fines()->where('status', Fine::STATUS_UNPAID)->count()
            : 0;

        if ($user && $user->isBorrower()) {
            $unreadNotificationsCount = $user->notifications()->whereNull('read_at')->count();
        } elseif ($user && $user->isAdmin() && $user->is_active) {
            $adminNotifications = $user->notifications()
                ->whereIn('type', Notification::ADMIN_ACTIVITY_TYPES)
                ->latest()
                ->limit(5)
                ->get(['id', 'type', 'title', 'message', 'read_at', 'created_at']);

            $unreadNotificationsCount = $user->notifications()
                ->whereIn('type', Notification::ADMIN_ACTIVITY_TYPES)
                ->whereNull('read_at')
                ->count();
        }
        $adminSidebarCounts = $user && $user->isAdmin() && $user->is_active
            ? fn () => [
                'pendingBorrowings' => Borrowing::query()
                    ->where('status', Borrowing::STATUS_PENDING)
                    ->count(),
                'pendingReturns' => Borrowing::query()
                    ->where('status', Borrowing::STATUS_APPROVED)
                    ->where('return_status', Borrowing::RETURN_REQUESTED)
                    ->count(),
                'unpaidCharges' => BookCharge::query()
                    ->where('status', BookCharge::STATUS_UNPAID)
                    ->count(),
                'unpaidFines' => Fine::query()
                    ->where('status', Fine::STATUS_UNPAID)
                    ->count(),
            ]
            : null;

        return array_merge(parent::share($request), [
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'temporaryPassword' => fn () => $request->session()->has('temporaryPassword')
                    ? Crypt::decryptString($request->session()->get('temporaryPassword'))
                    : null,
            ],
            'idleTimeoutSeconds' => (int) config('session.idle_timeout', 15) * 60,
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'unpaidFinesCount' => $unpaidFinesCount,
            'adminNotifications' => $adminNotifications,
            'adminSidebarCounts' => $adminSidebarCounts,
        ]);
    }
}
