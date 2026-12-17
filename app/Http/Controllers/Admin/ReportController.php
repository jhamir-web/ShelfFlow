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
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $startDate = $validated['start_date'] ?? '';
        $endDate = $validated['end_date'] ?? '';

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

        $borrowingStats = (clone $borrowingQuery)
            ->selectRaw(
                'COUNT(*) AS totalRequests,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS returned,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS rejected,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = ? AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdueActive,
                SUM(CASE WHEN `condition` = ? THEN 1 ELSE 0 END) AS damagedReturns,
                SUM(CASE WHEN `condition` = ? THEN 1 ELSE 0 END) AS lostReturns',
                [
                    Borrowing::STATUS_APPROVED,
                    Borrowing::STATUS_RETURNED,
                    Borrowing::STATUS_REJECTED,
                    Borrowing::STATUS_PENDING,
                    Borrowing::STATUS_APPROVED,
                    now('Asia/Manila')->startOfDay(),
                    Borrowing::CONDITION_DAMAGED,
                    Borrowing::CONDITION_LOST,
                ]
            )
            ->first();

        $fineStats = (clone $fineQuery)
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN amount ELSE 0 END) AS finesCollected,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) AS finesUnpaid',
                [Fine::STATUS_PAID, Fine::STATUS_UNPAID]
            )
            ->first();
        $chargeStats = (clone $chargeQuery)
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN amount ELSE 0 END) AS chargesCollected,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) AS chargesUnpaid',
                [BookCharge::STATUS_PAID, BookCharge::STATUS_UNPAID]
            )
            ->first();
        $bookStats = Book::query()
            ->whereNull('archived_at')
            ->selectRaw('COUNT(*) AS totalBooks, SUM(total_copies) AS totalCopies, SUM(available_copies) AS availableCopies')
            ->first();

        $finesCollected = (float) ($fineStats->finesCollected ?? 0);
        $finesUnpaid = (float) ($fineStats->finesUnpaid ?? 0);
        $chargesCollected = (float) ($chargeStats->chargesCollected ?? 0);
        $chargesUnpaid = (float) ($chargeStats->chargesUnpaid ?? 0);

        $summary = [
            'totalRequests' => (int) $borrowingStats->totalRequests,
            'approved' => (int) $borrowingStats->approved,
            'returned' => (int) $borrowingStats->returned,
            'rejected' => (int) $borrowingStats->rejected,
            'pending' => (int) $borrowingStats->pending,
            'overdueActive' => (int) $borrowingStats->overdueActive,
            'damagedReturns' => (int) $borrowingStats->damagedReturns,
            'lostReturns' => (int) $borrowingStats->lostReturns,
            'finesCollected' => $finesCollected,
            'finesUnpaid' => $finesUnpaid,
            'chargesCollected' => $chargesCollected,
            'chargesUnpaid' => $chargesUnpaid,
            'totalCollected' => $finesCollected + $chargesCollected,
            'totalOutstanding' => $finesUnpaid + $chargesUnpaid,
            'totalBooks' => (int) $bookStats->totalBooks,
            'totalCopies' => (int) $bookStats->totalCopies,
            'availableCopies' => (int) $bookStats->availableCopies,
        ];

        $transactions = (clone $borrowingQuery)
            ->select([
                'id', 'user_id', 'borrower_name', 'borrower_email', 'book_id', 'status',
                'return_status', 'condition', 'requested_at', 'due_date', 'returned_at',
            ])
            ->with(['user:id,name,email', 'book:id,title,isbn'])
            ->latest('requested_at')
            ->paginate(15)
            ->withQueryString();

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
