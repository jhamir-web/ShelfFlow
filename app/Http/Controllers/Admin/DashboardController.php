<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $todayStart = now('Asia/Manila')->startOfDay();
        $borrowingStats = Borrowing::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS currentlyBorrowed,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pendingBorrowRequests,
                SUM(CASE WHEN status = ? AND return_status = ? THEN 1 ELSE 0 END) AS pendingReturnRequests,
                SUM(CASE WHEN status = ? AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdueBorrowings',
                [
                    Borrowing::STATUS_APPROVED,
                    Borrowing::STATUS_PENDING,
                    Borrowing::STATUS_APPROVED,
                    Borrowing::RETURN_REQUESTED,
                    Borrowing::STATUS_APPROVED,
                    $todayStart,
                ]
            )
            ->first();

        $stats = [
            'totalBorrowers' => User::where('role', User::ROLE_BORROWER)->count(),
            'totalBooks' => Book::whereNull('archived_at')->count(),
            'availableCopies' => (int) Book::sum('available_copies'),
            'currentlyBorrowed' => (int) $borrowingStats->currentlyBorrowed,
            'pendingBorrowRequests' => (int) $borrowingStats->pendingBorrowRequests,
            'pendingReturnRequests' => (int) $borrowingStats->pendingReturnRequests,
            'overdueBorrowings' => (int) $borrowingStats->overdueBorrowings,
            'outstandingFines' => (float) Fine::where('status', Fine::STATUS_UNPAID)->sum('amount'),
        ];

        $recentTransactions = Borrowing::query()
            ->with(['user:id,name,email', 'book:id,title,isbn,cover_image,cover_image_mime,updated_at'])
            ->latest('requested_at')
            ->limit(5)
            ->get(['id', 'user_id', 'borrower_name', 'borrower_email', 'book_id', 'status', 'return_status', 'requested_at', 'due_date']);

        $recentBorrowers = User::query()
            ->where('role', User::ROLE_BORROWER)
            ->latest()
            ->limit(5)
            ->get(['id', 'name', 'email', 'created_at']);

        $popularBooks = Book::query()
            ->whereNull('archived_at')
            ->select(['id', 'title', 'author', 'isbn', 'cover_image', 'cover_image_mime', 'updated_at', 'available_copies', 'total_copies'])
            ->withCount('borrowings')
            ->orderByDesc('borrowings_count')
            ->orderBy('title')
            ->limit(5)
            ->get();

        return Inertia::render('admin/Dashboard', [
            'borrowingPeriodDays' => LibrarySetting::current()->borrowing_period_days,
            'stats' => $stats,
            'recentTransactions' => $recentTransactions,
            'recentBorrowers' => $recentBorrowers,
            'popularBooks' => $popularBooks,
        ]);
    }
}
