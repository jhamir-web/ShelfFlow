<?php

namespace App\Services;

use App\Models\Borrowing;
use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public function notify(User|int $user, string $type, string $title, string $message, ?string $uniqueKey = null): Notification
    {
        $userId = $user instanceof User ? $user->id : $user;

        if ($uniqueKey !== null) {
            return Notification::firstOrCreate(
                ['user_id' => $userId, 'unique_key' => $uniqueKey],
                [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                ],
            );
        }

        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function notifyAdmins(string $type, string $title, string $message, string $eventKey): void
    {
        foreach (User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->pluck('id') as $adminId) {
            $this->notify(
                (int) $adminId,
                $type,
                $title,
                $message,
                "admin:{$eventKey}"
            );
        }
    }

    /**
     * Generate due-soon and overdue reminders for a borrower without duplicates.
     */
    public function syncDueAndOverdueReminders(User $user): void
    {
        $todayStart = now('Asia/Manila')->startOfDay();
        $tomorrowEnd = now('Asia/Manila')->addDay()->endOfDay();

        $approvedBorrowings = $user->borrowings()
            ->with('book:id,title')
            ->where('status', Borrowing::STATUS_APPROVED)
            ->where('due_date', '<=', $tomorrowEnd)
            ->get(['id', 'user_id', 'book_id', 'due_date']);

        foreach ($approvedBorrowings as $borrowing) {
            $title = $borrowing->book?->title ?? 'Borrowed Book';
            $dueFormatted = $borrowing->due_date->timezone('Asia/Manila')->format('M d, Y');

            if ($borrowing->due_date->lt($todayStart)) {
                $this->notify(
                    $user->id,
                    'overdue',
                    'Book Overdue',
                    "\"{$title}\" was due on {$dueFormatted}. Please return it to avoid additional ₱5/day fines.",
                    "overdue:{$borrowing->id}"
                );
            } elseif ($borrowing->due_date->lte($tomorrowEnd)) {
                $this->notify(
                    $user->id,
                    'due_soon',
                    'Due Date Approaching',
                    "\"{$title}\" is due on {$dueFormatted}.",
                    "due_soon:{$borrowing->id}"
                );
            }
        }
    }
}
