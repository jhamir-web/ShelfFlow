<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Fine;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $startDate = $request->query('start_date', '');
        $endDate = $request->query('end_date', '');

        $start = $startDate ? Carbon::parse((string) $startDate, 'Asia/Manila')->startOfDay() : null;
        $end = $endDate ? Carbon::parse((string) $endDate, 'Asia/Manila')->endOfDay() : null;

        $borrowingQuery = Borrowing::query()
            ->when($start, fn ($q) => $q->where('requested_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('requested_at', '<=', $end));

        $fineQuery = Fine::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end));

        $chargeQuery = BookCharge::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end));

        $finesCollected = (float) (clone $fineQuery)->where('status', Fine::STATUS_PAID)->sum('amount');
        $finesUnpaid = (float) (clone $fineQuery)->where('status', Fine::STATUS_UNPAID)->sum('amount');
        $chargesCollected = (float) (clone $chargeQuery)->where('status', BookCharge::STATUS_PAID)->sum('amount');
        $chargesUnpaid = (float) (clone $chargeQuery)->where('status', BookCharge::STATUS_UNPAID)->sum('amount');

        $summary = [
            'totalRequests' => (clone $borrowingQuery)->count(),
            'approved' => (clone $borrowingQuery)->where('status', Borrowing::STATUS_APPROVED)->count(),
            'returned' => (clone $borrowingQuery)->where('status', Borrowing::STATUS_RETURNED)->count(),
            'rejected' => (clone $borrowingQuery)->where('status', Borrowing::STATUS_REJECTED)->count(),
            'pending' => (clone $borrowingQuery)->where('status', Borrowing::STATUS_PENDING)->count(),
            'overdueActive' => (clone $borrowingQuery)
                ->where('status', Borrowing::STATUS_APPROVED)
                ->whereNotNull('due_date')
                ->where('due_date', '<', now('Asia/Manila')->startOfDay())
                ->count(),
            'damagedReturns' => (clone $borrowingQuery)->where('condition', Borrowing::CONDITION_DAMAGED)->count(),
            'lostReturns' => (clone $borrowingQuery)->where('condition', Borrowing::CONDITION_LOST)->count(),
            'finesCollected' => $finesCollected,
            'finesUnpaid' => $finesUnpaid,
            'chargesCollected' => $chargesCollected,
            'chargesUnpaid' => $chargesUnpaid,
            'totalCollected' => $finesCollected + $chargesCollected,
            'totalOutstanding' => $finesUnpaid + $chargesUnpaid,
            'totalBooks' => Book::count(),
            'totalCopies' => (int) Book::sum('total_copies'),
            'availableCopies' => (int) Book::sum('available_copies'),
        ];

        $transactions = (clone $borrowingQuery)
            ->with(['user:id,name,email', 'book:id,title,isbn'])
            ->latest('requested_at')
            ->limit(15)
            ->get(['id', 'user_id', 'borrower_name', 'borrower_email', 'book_id', 'status', 'return_status', 'condition', 'requested_at', 'due_date', 'returned_at']);

        return Inertia::render('admin/Reports/Index', [
            'summary' => $summary,
            'transactions' => $transactions,
            'filters' => [
                'start_date' => (string) $startDate,
                'end_date' => (string) $endDate,
            ],
        ]);
    }
}
