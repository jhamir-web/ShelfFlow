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

        $currentlyBorrowed = $user->borrowings()
            ->where('status', Borrowing::STATUS_APPROVED)
            ->count();

        $pendingRequests = $user->borrowings()
            ->where('status', Borrowing::STATUS_PENDING)
            ->count();

        $overdueBooks = $user->borrowings()
            ->where('status', Borrowing::STATUS_APPROVED)
            ->whereNotNull('due_date')
            ->where('due_date', '<', $todayStart)
            ->count();

        $outstandingFines = (float) $user->fines()
            ->where('status', Fine::STATUS_UNPAID)
            ->sum('amount');

        $totalReturned = $user->borrowings()
            ->where('status', Borrowing::STATUS_RETURNED)
            ->count();

        $activeBorrowings = $user->borrowings()
            ->with(['book:id,title,author,isbn'])
            ->where('status', Borrowing::STATUS_APPROVED)
            ->orderBy('due_date')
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
                'currentlyBorrowed' => $currentlyBorrowed,
                'pendingRequests' => $pendingRequests,
                'overdueBooks' => $overdueBooks,
                'outstandingFines' => $outstandingFines,
                'totalReturned' => $totalReturned,
            ],
            'activeBorrowings' => $activeBorrowings,
            'pendingBorrowings' => $pendingBorrowings,
            'recentActivity' => $recentActivity,
            'recentlyReturned' => $recentlyReturned,
        ]);
    }
}
