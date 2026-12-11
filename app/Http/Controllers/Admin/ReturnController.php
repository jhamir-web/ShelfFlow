<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReturnController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = (string) $request->query('filter', 'requested');
        $search = trim((string) $request->query('search', ''));

        $borrowings = Borrowing::query()
            ->with([
                'user:id,name,email',
                'book:id,title,author,isbn,available_copies,total_copies',
                'fine:id,borrowing_id,overdue_days,amount,status',
            ])
            ->whereIn('status', [Borrowing::STATUS_APPROVED, Borrowing::STATUS_RETURNED])
            ->when($filter === 'requested', fn ($q) => $q->where('status', Borrowing::STATUS_APPROVED)->where('return_status', Borrowing::RETURN_REQUESTED))
            ->when($filter === 'overdue', fn ($q) => $q->where('status', Borrowing::STATUS_APPROVED)->where('due_date', '<', now()->startOfDay()))
            ->when($filter === 'confirmed', fn ($q) => $q->where('return_status', Borrowing::RETURN_CONFIRMED))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Returns/Index', [
            'borrowings' => $borrowings,
            'filters' => [
                'filter' => $filter,
                'search' => $search,
            ],
        ]);
    }

    public function confirm(Request $request, Borrowing $borrowing, WorkingDayCalculator $calculator): RedirectResponse
    {
        $admin = $request->user();

        DB::transaction(function () use ($borrowing, $admin, $calculator) {
            $lockedBorrowing = Borrowing::query()
                ->whereKey($borrowing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrowing->status !== Borrowing::STATUS_APPROVED || $lockedBorrowing->return_status === Borrowing::RETURN_CONFIRMED) {
                throw ValidationException::withMessages([
                    'return' => 'This borrowing has already been returned or is not eligible for return.',
                ]);
            }

            $lockedBook = Book::query()
                ->whereKey($lockedBorrowing->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBook->available_copies < $lockedBook->total_copies) {
                $lockedBook->increment('available_copies');
            }

            $returnedAt = now();

            $lockedBorrowing->update([
                'status' => Borrowing::STATUS_RETURNED,
                'return_status' => Borrowing::RETURN_CONFIRMED,
                'returned_at' => $returnedAt,
                'returned_by' => $admin->id,
            ]);

            if ($lockedBorrowing->due_date) {
                $overdueDays = $calculator->countOverdueWorkingDays($lockedBorrowing->due_date, $returnedAt);

                if ($overdueDays > 0) {
                    Fine::firstOrCreate(
                        ['borrowing_id' => $lockedBorrowing->id],
                        [
                            'user_id' => $lockedBorrowing->user_id,
                            'overdue_days' => $overdueDays,
                            'amount' => $overdueDays * Fine::RATE_PER_DAY,
                            'status' => Fine::STATUS_UNPAID,
                        ],
                    );
                }
            }
        });

        return back()->with('success', 'Book return confirmed successfully.');
    }
}
