<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\LibrarySetting;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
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

        $borrowings = $request->user()
            ->borrowings()
            ->with([
                'book:id,title,author,isbn,cover_image,cover_image_mime',
                'approver:id,name',
                'fine:id,borrowing_id,overdue_days,amount,status,paid_at',
            ])
            ->when($status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('borrower/Borrowings/Index', [
            'borrowings' => $borrowings,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        DB::transaction(function () use ($request, $notifications, $validated) {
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
        });

        return back()->with('success', 'Borrowing request submitted successfully.');
    }

    public function destroy(Request $request, Borrowing $borrowing): RedirectResponse
    {
        if ($borrowing->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->withErrors([
                'borrow' => 'Only pending borrowing requests can be cancelled.',
            ]);
        }

        $borrowing->delete();

        return back()->with('success', 'Borrowing request cancelled.');
    }

    public function requestReturn(Request $request, Borrowing $borrowing, NotificationService $notifications): RedirectResponse
    {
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

        $borrowing->update([
            'return_status' => Borrowing::RETURN_REQUESTED,
            'return_requested_at' => now(),
        ]);

        $borrowing->loadMissing('book:id,title');
        $notifications->notifyAdmins(
            Notification::TYPE_ADMIN_RETURN_REQUEST,
            'Return request received',
            "{$request->user()->name} requested to return \"{$borrowing->book->title}\".",
            "return-request:{$borrowing->id}"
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
            ->with(['book:id,title,author,isbn,cover_image,cover_image_mime'])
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
