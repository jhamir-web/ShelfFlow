<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function open(Request $request, Notification $notification): RedirectResponse
    {
        $notification = $this->ownedNotification($request, $notification);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return to_route(match ($notification->type) {
            Notification::TYPE_ADMIN_REGISTRATION => 'admin.borrowers.index',
            Notification::TYPE_ADMIN_BORROWING_REQUEST => 'admin.borrowings.index',
            Notification::TYPE_ADMIN_RETURN_REQUEST => 'admin.returns.index',
            default => abort(404),
        });
    }

    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        $notification = $this->ownedNotification($request, $notification);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->notifications()
            ->whereIn('type', Notification::ADMIN_ACTIVITY_TYPES)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }

    private function ownedNotification(Request $request, Notification $notification): Notification
    {
        return $request->user()
            ->notifications()
            ->whereIn('type', Notification::ADMIN_ACTIVITY_TYPES)
            ->whereKey($notification->id)
            ->firstOrFail();
    }
}
