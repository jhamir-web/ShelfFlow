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

        $stats = [
            'totalBorrowers' => User::where('role', User::ROLE_BORROWER)->count(),
            'totalBooks' => Book::count(),
            'availableCopies' => (int) Book::sum('available_copies'),
            'currentlyBorrowed' => Borrowing::where('status', Borrowing::STATUS_APPROVED)->count(),
            'pendingBorrowRequests' => Borrowing::where('status', Borrowing::STATUS_PENDING)->count(),
            'pendingReturnRequests' => Borrowing::where('status', Borrowing::STATUS_APPROVED)
                ->where('return_status', Borrowing::RETURN_REQUESTED)
                ->count(),
            'overdueBorrowings' => Borrowing::where('status', Borrowing::STATUS_APPROVED)
                ->whereNotNull('due_date')
                ->where('due_date', '<', $todayStart)
                ->count(),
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
