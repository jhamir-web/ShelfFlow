<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\LibrarySetting;
use App\Models\Notification;
use App\Models\User;
use App\Services\BorrowingLifecycleBroadcaster;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BorrowingController extends Controller
{
    public function index(Request $request, NotificationService $notificationService): Response
    {
        $notificationService->syncDueAndOverdueReminders($request->user());
        $status = (string) $request->query('status', '');
        $todayStart = now('Asia/Manila')->startOfDay();

        $borrowings = $request->user()
            ->borrowings()
            ->select([
                'id', 'book_id', 'status', 'return_status', 'requested_at', 'borrowed_at',
                'due_date', 'returned_at', 'condition', 'inspection_notes', 'rejection_reason',
            ])
            ->with([
                'book:id,title,author,isbn,cover_image,cover_image_mime',
                'approver:id,name',
                'fine:id,borrowing_id,overdue_days,amount,status,paid_at',
            ])
            ->when($status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                Borrowing::STATUS_APPROVED,
                Borrowing::STATUS_PENDING,
            ])
            ->latest('requested_at')
            ->paginate(10)
            ->through(function (Borrowing $borrowing) use ($todayStart) {
                $borrowing->setAttribute(
                    'is_overdue',
                    $borrowing->status === Borrowing::STATUS_APPROVED
                        && $borrowing->due_date !== null
                        && $borrowing->due_date->lt($todayStart),
                );

                return $borrowing;
            })
            ->withQueryString();

        return Inertia::render('borrower/Borrowings/Index', [
            'borrowings' => $borrowings,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function store(
        Request $request,
        NotificationService $notifications,
        BorrowingLifecycleBroadcaster $realtime,
    ): RedirectResponse {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $borrowing = DB::transaction(function () use ($request, $notifications, $validated) {
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->hasAnyUnpaidCharges()) {
                throw ValidationException::withMessages([
                    'borrow' => 'You cannot submit new borrowing requests while you have unpaid fines or book charges.',
                ]);
            }

            $activeApprovedCount = $user->borrowings()
                ->where('status', Borrowing::STATUS_APPROVED)
                ->count();

            if ($activeApprovedCount >= LibrarySetting::current()->max_active_borrowings) {
                throw ValidationException::withMessages([
                    'borrow' => 'You have reached the maximum number of active borrowed books.',
                ]);
            }

            $book = Book::query()->whereKey($validated['book_id'])->lockForUpdate()->firstOrFail();

            if ($book->archived_at !== null) {
                throw ValidationException::withMessages([
                    'borrow' => 'This book has been archived and is no longer available for borrowing.',
                ]);
            }

            if ($book->available_copies < 1) {
                throw ValidationException::withMessages([
                    'borrow' => 'This book currently has no available copies.',
                ]);
            }

            $hasDuplicate = $user->borrowings()
                ->where('book_id', $book->id)
                ->whereIn('status', [Borrowing::STATUS_PENDING, Borrowing::STATUS_APPROVED])
                ->exists();

            if ($hasDuplicate) {
                throw ValidationException::withMessages([
                    'borrow' => 'You already have a pending or active borrowing for this book.',
                ]);
            }

            $borrowing = Borrowing::create([
                'user_id' => $user->id,
                'borrower_name' => $user->name,
                'borrower_email' => $user->email,
                'book_id' => $book->id,
                'status' => Borrowing::STATUS_PENDING,
                'requested_at' => now(),
            ]);

            $notifications->notify(
                $user->id,
                'borrowing_requested',
                'Borrowing Request Submitted',
                "Your request to borrow \"{$book->title}\" has been submitted and is awaiting admin approval."
            );

            $notifications->notifyAdmins(
                Notification::TYPE_ADMIN_BORROWING_REQUEST,
                'New borrowing request',
                "{$user->name} requested to borrow \"{$book->title}\".",
                "borrowing-request:{$borrowing->id}"
            );

            return $borrowing;
        });

        $realtime->broadcast(
            activity: 'requested',
            borrowingId: $borrowing->id,
            borrowerId: $borrowing->user_id,
            bookId: $borrowing->book_id,
            bookTitle: $borrowing->book->title,
            status: Borrowing::STATUS_PENDING,
            returnStatus: Borrowing::RETURN_NONE,
            availableCopies: $borrowing->book->available_copies,
            borrowerName: $borrowing->borrower_name,
        );

        return back()->with('success', 'Borrowing request submitted successfully.');
    }

    public function destroy(
        Request $request,
        Borrowing $borrowing,
        BorrowingLifecycleBroadcaster $realtime,
    ): RedirectResponse {
        if ($borrowing->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->withErrors([
                'borrow' => 'Only pending borrowing requests can be cancelled.',
            ]);
        }

        $cancelled = DB::transaction(function () use ($borrowing) {
            $lockedBorrowing = Borrowing::query()
                ->whereKey($borrowing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrowing->status !== Borrowing::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'borrow' => 'Only pending borrowing requests can be cancelled.',
                ]);
            }

            $lockedBorrowing->loadMissing('book:id,title,available_copies');
            $data = [
                'borrowing_id' => $lockedBorrowing->id,
                'borrower_id' => $lockedBorrowing->user_id,
                'borrower_name' => $lockedBorrowing->borrower_name,
                'book_id' => $lockedBorrowing->book_id,
                'book_title' => $lockedBorrowing->book->title,
                'available_copies' => $lockedBorrowing->book->available_copies,
            ];
            $lockedBorrowing->delete();

            return $data;
        });

        $realtime->broadcast(
            activity: 'cancelled',
            borrowingId: $cancelled['borrowing_id'],
            borrowerId: $cancelled['borrower_id'],
            bookId: $cancelled['book_id'],
            bookTitle: $cancelled['book_title'],
            status: 'cancelled',
            returnStatus: Borrowing::RETURN_NONE,
            availableCopies: $cancelled['available_copies'],
            borrowerName: $cancelled['borrower_name'],
        );

        return back()->with('success', 'Borrowing request cancelled.');
    }

    public function requestReturn(
        Request $request,
        Borrowing $borrowing,
        NotificationService $notifications,
        BorrowingLifecycleBroadcaster $realtime,
    ): RedirectResponse {
        if ($borrowing->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        if ($borrowing->status !== Borrowing::STATUS_APPROVED) {
            return back()->withErrors([
                'borrow' => 'Only approved borrowings can be requested for return.',
            ]);
        }

        if ($borrowing->return_status !== Borrowing::RETURN_NONE) {
            return back()->withErrors([
                'borrow' => 'A return request has already been submitted for this borrowing.',
            ]);
        }

        $return = DB::transaction(function () use ($borrowing, $request, $notifications) {
            $lockedBorrowing = Borrowing::query()
                ->whereKey($borrowing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrowing->user_id !== $request->user()->id) {
                abort(403, 'Unauthorized action.');
            }

            if ($lockedBorrowing->status !== Borrowing::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'borrow' => 'Only approved borrowings can be requested for return.',
                ]);
            }

            if ($lockedBorrowing->return_status !== Borrowing::RETURN_NONE) {
                throw ValidationException::withMessages([
                    'borrow' => 'A return request has already been submitted for this borrowing.',
                ]);
            }

            $lockedBorrowing->update([
                'return_status' => Borrowing::RETURN_REQUESTED,
                'return_requested_at' => now(),
            ]);

            $lockedBorrowing->loadMissing('book:id,title,available_copies');
            $notifications->notifyAdmins(
                Notification::TYPE_ADMIN_RETURN_REQUEST,
                'Return request received',
                "{$request->user()->name} requested to return \"{$lockedBorrowing->book->title}\".",
                "return-request:{$lockedBorrowing->id}"
            );

            return [
                'borrowing_id' => $lockedBorrowing->id,
                'borrower_id' => $lockedBorrowing->user_id,
                'borrower_name' => $lockedBorrowing->borrower_name,
                'book_id' => $lockedBorrowing->book_id,
                'book_title' => $lockedBorrowing->book->title,
                'available_copies' => $lockedBorrowing->book->available_copies,
            ];
        });

        $realtime->broadcast(
            activity: 'return_requested',
            borrowingId: $return['borrowing_id'],
            borrowerId: $return['borrower_id'],
            bookId: $return['book_id'],
            bookTitle: $return['book_title'],
            status: Borrowing::STATUS_APPROVED,
            returnStatus: Borrowing::RETURN_REQUESTED,
            availableCopies: $return['available_copies'],
            borrowerName: $return['borrower_name'],
        );

        return back()->with('success', 'Return request submitted. Please bring the book to the library for confirmation.');
    }

    public function history(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));
        $todayStart = now('Asia/Manila')->startOfDay();

        $borrowings = $request->user()
            ->borrowings()
            ->with([
                'book:id,title,author,isbn,cover_image,cover_image_mime',
                'inspectionImages:id,borrowing_id,mime_type',
            ])
            ->when($status === 'overdue', fn ($q) => $q->where('status', Borrowing::STATUS_APPROVED)->whereNotNull('due_date')->where('due_date', '<', $todayStart))
            ->when($status !== '' && $status !== 'overdue', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
            })
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Borrowing $b) use ($todayStart) {
                return [
                    'id' => $b->id,
                    'status' => $b->status,
                    'return_status' => $b->return_status,
                    'requested_at' => $b->requested_at?->toIso8601String(),
                    'borrowed_at' => $b->borrowed_at?->toIso8601String(),
                    'due_date' => $b->due_date?->toIso8601String(),
                    'returned_at' => $b->returned_at?->toIso8601String(),
                    'rejection_reason' => $b->rejection_reason,
                    'condition' => $b->condition,
                    'inspection_notes' => $b->inspection_notes,
                    'inspection_image_urls' => $b->inspectionImages
                        ->map(fn ($image) => route('borrowings.inspection-images.show', $image))
                        ->all(),
                    'is_overdue' => $b->status === Borrowing::STATUS_APPROVED && $b->due_date !== null && $b->due_date->lt($todayStart),
                    'book' => $b->book,
                ];
            });

        return Inertia::render('borrower/Borrowings/History', [
            'borrowings' => $borrowings,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }
}
