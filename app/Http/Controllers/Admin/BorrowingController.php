<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\LibrarySetting;
use App\Models\User;
use App\Services\BorrowingLifecycleBroadcaster;
use App\Services\NotificationService;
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
            ->select([
                'id', 'user_id', 'borrower_name', 'borrower_email', 'book_id', 'approved_by',
                'status', 'requested_at', 'borrowed_at', 'due_date',
            ])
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
                    })->orWhere('borrower_name', 'like', "%{$search}%")
                        ->orWhere('borrower_email', 'like', "%{$search}%")
                        ->orWhereHas('book', function ($bq) use ($search) {
                            $bq->where('title', 'like', "%{$search}%")
                                ->orWhere('isbn', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Borrowing::STATUS_PENDING])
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

    public function approve(
        Request $request,
        Borrowing $borrowing,
        WorkingDayCalculator $calculator,
        NotificationService $notifications,
        BorrowingLifecycleBroadcaster $realtime,
    ): RedirectResponse {
        $admin = $request->user();

        $approved = DB::transaction(function () use ($borrowing, $admin, $calculator, $notifications) {
            $borrower = User::query()
                ->whereKey($borrowing->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBorrowing = Borrowing::query()
                ->whereKey($borrowing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrowing->status !== Borrowing::STATUS_PENDING || ! $borrower->is_active) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Only pending requests from active borrowers can be approved.',
                ]);
            }

            if ($borrower->hasAnyUnpaidCharges()) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Borrower has unpaid fines or book charges and cannot be issued books.',
                ]);
            }

            $activeCount = Borrowing::query()
                ->where('user_id', $borrower->id)
                ->where('status', Borrowing::STATUS_APPROVED)
                ->lockForUpdate()
                ->count();

            $settings = LibrarySetting::current();

            if ($activeCount >= $settings->max_active_borrowings) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Borrower has reached the maximum number of active borrowed books.',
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
                'borrower_name' => $borrower->name,
                'borrower_email' => $borrower->email,
                'approved_by' => $admin->id,
                'borrowed_at' => $issuedAt,
                'due_date' => $calculator->addWorkingDays($issuedAt, $settings->borrowing_period_days),
            ]);

            $dueFormatted = $lockedBorrowing->due_date->timezone('Asia/Manila')->format('M d, Y');
            $notifications->notify(
                $borrower->id,
                'borrowing_approved',
                'Borrowing Request Approved & Issued',
                "Your request for \"{$lockedBook->title}\" has been approved and issued. Due date: {$dueFormatted}."
            );

            return [
                'borrowing_id' => $lockedBorrowing->id,
                'borrower_id' => $borrower->id,
                'borrower_name' => $borrower->name,
                'book_id' => $lockedBook->id,
                'book_title' => $lockedBook->title,
                'available_copies' => $lockedBook->available_copies,
            ];
        });

        $realtime->broadcast(
            activity: 'approved',
            borrowingId: $approved['borrowing_id'],
            borrowerId: $approved['borrower_id'],
            bookId: $approved['book_id'],
            bookTitle: $approved['book_title'],
            status: Borrowing::STATUS_APPROVED,
            returnStatus: Borrowing::RETURN_NONE,
            availableCopies: $approved['available_copies'],
            borrowerName: $approved['borrower_name'],
        );

        return back()->with('success', 'Borrowing request approved and book issued.');
    }

    public function reject(
        Request $request,
        Borrowing $borrowing,
        NotificationService $notifications,
        BorrowingLifecycleBroadcaster $realtime,
    ): RedirectResponse {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:1000'],
        ]);
        $remarks = trim($validated['remarks']);

        if ($remarks === '') {
            throw ValidationException::withMessages([
                'remarks' => 'Please provide a reason for rejecting this request.',
            ]);
        }

        $rejected = DB::transaction(function () use ($borrowing, $request, $notifications, $remarks) {
            User::query()->whereKey($borrowing->user_id)->lockForUpdate()->firstOrFail();

            $lockedBorrowing = Borrowing::query()
                ->whereKey($borrowing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrowing->status !== Borrowing::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Only pending requests can be rejected.',
                ]);
            }

            $lockedBorrowing->update([
                'status' => Borrowing::STATUS_REJECTED,
                'rejection_reason' => $remarks,
                'rejected_at' => now(),
                'rejected_by' => $request->user()->id,
            ]);

            $lockedBorrowing->loadMissing('book:id,title,available_copies');
            $bookTitle = $lockedBorrowing->book?->title ?? 'requested book';
            $notifications->notify(
                $lockedBorrowing->user_id,
                'borrowing_rejected',
                'Borrowing Request Rejected',
                "Your request to borrow \"{$bookTitle}\" was rejected. Reason: {$remarks}"
            );

            return [
                'borrowing_id' => $lockedBorrowing->id,
                'borrower_id' => $lockedBorrowing->user_id,
                'borrower_name' => $lockedBorrowing->borrower_name,
                'book_id' => $lockedBorrowing->book_id,
                'book_title' => $bookTitle,
                'available_copies' => $lockedBorrowing->book?->available_copies ?? 0,
            ];
        });

        $realtime->broadcast(
            activity: 'rejected',
            borrowingId: $rejected['borrowing_id'],
            borrowerId: $rejected['borrower_id'],
            bookId: $rejected['book_id'],
            bookTitle: $rejected['book_title'],
            status: Borrowing::STATUS_REJECTED,
            returnStatus: Borrowing::RETURN_NONE,
            availableCopies: $rejected['available_copies'],
            borrowerName: $rejected['borrower_name'],
        );

        return back()->with('success', 'Borrowing request rejected.');
    }

    public function active(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', '');
        $todayStart = now('Asia/Manila')->startOfDay();

        $borrowings = Borrowing::query()
            ->with([
                'user:id,name,email',
                'book:id,title,author,isbn',
            ])
            ->where('status', Borrowing::STATUS_APPROVED)
            ->when($filter === 'overdue', fn ($q) => $q->whereNotNull('due_date')->where('due_date', '<', $todayStart))
            ->when($filter === 'on_time', fn ($q) => $q->where(fn ($dq) => $dq->whereNull('due_date')->orWhere('due_date', '>=', $todayStart)))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhere('borrower_name', 'like', "%{$search}%")
                        ->orWhere('borrower_email', 'like', "%{$search}%")
                        ->orWhereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->orderBy('due_date')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Borrowing $b) use ($todayStart) {
                return [
                    'id' => $b->id,
                    'status' => $b->status,
                    'return_status' => $b->return_status,
                    'borrower_name' => $b->borrower_name,
                    'borrower_email' => $b->borrower_email,
                    'borrowed_at' => $b->borrowed_at?->toIso8601String(),
                    'due_date' => $b->due_date?->toIso8601String(),
                    'is_overdue' => $b->due_date !== null && $b->due_date->lt($todayStart),
                    'user' => $b->user,
                    'book' => $b->book,
                ];
            });

        return Inertia::render('admin/Borrowings/Active', [
            'borrowings' => $borrowings,
            'filters' => [
                'search' => $search,
                'filter' => $filter,
            ],
        ]);
    }
}
