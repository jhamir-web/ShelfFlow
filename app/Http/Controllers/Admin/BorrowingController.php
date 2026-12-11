<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BorrowingController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $borrowings = Borrowing::query()
            ->with([
                'user:id,name,email',
                'book:id,title,author,isbn,available_copies,total_copies',
                'approver:id,name',
            ])
            ->when($status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('book', function ($bq) use ($search) {
                        $bq->where('title', 'like', "%{$search}%")
                            ->orWhere('isbn', 'like', "%{$search}%");
                    });
                });
            })
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Borrowings/Index', [
            'borrowings' => $borrowings,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function approve(Request $request, Borrowing $borrowing, WorkingDayCalculator $calculator): RedirectResponse
    {
        $admin = $request->user();

        DB::transaction(function () use ($borrowing, $admin, $calculator) {
            $lockedBorrowing = Borrowing::query()
                ->whereKey($borrowing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrowing->status !== Borrowing::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Only pending requests can be approved.',
                ]);
            }

            $borrower = $lockedBorrowing->user;

            if ($borrower->hasUnpaidFines()) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Borrower has unpaid fines and cannot be issued books.',
                ]);
            }

            $activeCount = Borrowing::query()
                ->where('user_id', $borrower->id)
                ->where('status', Borrowing::STATUS_APPROVED)
                ->lockForUpdate()
                ->count();

            if ($activeCount >= 3) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Borrower has reached the maximum of 3 active borrowed books.',
                ]);
            }

            $lockedBook = Book::query()
                ->whereKey($lockedBorrowing->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBook->available_copies < 1) {
                throw ValidationException::withMessages([
                    'borrowing' => 'No available copies left for this book.',
                ]);
            }

            $lockedBook->decrement('available_copies');

            $issuedAt = now();
            $lockedBorrowing->update([
                'status' => Borrowing::STATUS_APPROVED,
                'approved_by' => $admin->id,
                'borrowed_at' => $issuedAt,
                'due_date' => $calculator->addWorkingDays($issuedAt, 3),
            ]);
        });

        return back()->with('success', 'Borrowing request approved and book issued.');
    }

    public function reject(Request $request, Borrowing $borrowing): RedirectResponse
    {
        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->withErrors([
                'borrowing' => 'Only pending requests can be rejected.',
            ]);
        }

        $borrowing->update([
            'status' => Borrowing::STATUS_REJECTED,
            'approved_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Borrowing request rejected.');
    }
}
