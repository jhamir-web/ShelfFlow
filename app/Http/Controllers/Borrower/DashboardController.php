<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, NotificationService $notificationService): Response
    {
        $user = $request->user();
        $notificationService->syncDueAndOverdueReminders($user);
        $settings = LibrarySetting::current();
        $todayStart = now('Asia/Manila')->startOfDay();
        $borrowingStats = $user->borrowings()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS currentlyBorrowed,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pendingRequests,
                SUM(CASE WHEN status = ? AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdueBooks,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS totalReturned',
                [
                    Borrowing::STATUS_APPROVED,
                    Borrowing::STATUS_PENDING,
                    Borrowing::STATUS_APPROVED,
                    $todayStart,
                    Borrowing::STATUS_RETURNED,
                ]
            )
            ->first();

        $outstandingFines = (float) $user->fines()
            ->where('status', Fine::STATUS_UNPAID)
            ->sum('amount');

        $activeBorrowings = $user->borrowings()
            ->with(['book:id,title,author,isbn'])
            ->where('status', Borrowing::STATUS_APPROVED)
            ->orderBy('due_date')
            ->limit(5)
            ->get(['id', 'book_id', 'status', 'return_status', 'borrowed_at', 'due_date'])
            ->map(function (Borrowing $borrowing) use ($todayStart) {
                return [
                    'id' => $borrowing->id,
                    'book' => $borrowing->book,
                    'return_status' => $borrowing->return_status,
                    'due_date' => $borrowing->due_date?->toIso8601String(),
                    'is_overdue' => $borrowing->due_date !== null && $borrowing->due_date->lt($todayStart),
                ];
            });

        $pendingBorrowings = $user->borrowings()
            ->with(['book:id,title,author,isbn'])
            ->where('status', Borrowing::STATUS_PENDING)
            ->latest('requested_at')
            ->limit(5)
            ->get(['id', 'book_id', 'status', 'requested_at']);

        $recentActivity = $user->borrowings()
            ->with(['book:id,title,author,isbn'])
            ->latest('requested_at')
            ->limit(5)
            ->get(['id', 'book_id', 'status', 'return_status', 'requested_at', 'due_date']);

        $recentlyReturned = $user->borrowings()
            ->with(['book:id,title,author,isbn'])
            ->where('status', Borrowing::STATUS_RETURNED)
            ->latest('returned_at')
            ->limit(5)
            ->get(['id', 'book_id', 'returned_at']);

        return Inertia::render('borrower/Dashboard', [
            'fineRatePerWorkingDay' => (float) $settings->fine_rate_per_working_day,
            'maxActiveBorrowings' => $settings->max_active_borrowings,
            'stats' => [
                'currentlyBorrowed' => (int) $borrowingStats->currentlyBorrowed,
                'pendingRequests' => (int) $borrowingStats->pendingRequests,
                'overdueBooks' => (int) $borrowingStats->overdueBooks,
                'outstandingFines' => $outstandingFines,
                'totalReturned' => (int) $borrowingStats->totalReturned,
            ],
            'activeBorrowings' => $activeBorrowings,
            'pendingBorrowings' => $pendingBorrowings,
            'recentActivity' => $recentActivity,
            'recentlyReturned' => $recentlyReturned,
        ]);
    }
}
