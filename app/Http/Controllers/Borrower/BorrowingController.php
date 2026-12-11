<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $user = $request->user();

        if ($user->hasUnpaidFines()) {
            return back()->withErrors([
                'borrow' => 'You cannot submit new borrowing requests while you have unpaid fines.',
            ]);
        }

        $activeApprovedCount = $user->borrowings()
            ->where('status', Borrowing::STATUS_APPROVED)
            ->count();

        if ($activeApprovedCount >= 3) {
            return back()->withErrors([
                'borrow' => 'You have reached the maximum limit of 3 active borrowed books.',
            ]);
        }

        $book = Book::findOrFail($validated['book_id']);

        if ($book->available_copies < 1) {
            return back()->withErrors([
                'borrow' => 'This book currently has no available copies.',
            ]);
        }

        $hasDuplicate = $user->borrowings()
            ->where('book_id', $book->id)
            ->whereIn('status', [Borrowing::STATUS_PENDING, Borrowing::STATUS_APPROVED])
            ->exists();

        if ($hasDuplicate) {
            return back()->withErrors([
                'borrow' => 'You already have a pending or active borrowing for this book.',
            ]);
        }

        Borrowing::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => Borrowing::STATUS_PENDING,
            'requested_at' => now(),
        ]);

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

    public function requestReturn(Request $request, Borrowing $borrowing): RedirectResponse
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

        return back()->with('success', 'Return request submitted. Please bring the book to the library for confirmation.');
    }
}
