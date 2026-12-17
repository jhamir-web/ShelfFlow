<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\LibrarySetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BrowseBookController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $settings = LibrarySetting::current();
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id', '');

        $books = Book::query()
            ->whereNull('archived_at')
            ->select([
                'id', 'title', 'isbn', 'author', 'publisher', 'publication_year',
                'category_id', 'description', 'cover_image', 'cover_image_mime',
                'total_copies', 'available_copies', 'created_at', 'updated_at',
            ])
            ->with('category:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== '', function ($query) use ($categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $activeBorrowings = $user->borrowings()
            ->whereIn('status', [Borrowing::STATUS_PENDING, Borrowing::STATUS_APPROVED])
            ->get(['id', 'book_id', 'status', 'return_status']);

        return Inertia::render('borrower/Books/Index', [
            'books' => $books,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
            ],
            'borrowingSummary' => [
                'activeApprovedCount' => $activeBorrowings->where('status', Borrowing::STATUS_APPROVED)->count(),
                'maxActiveBorrowings' => $settings->max_active_borrowings,
                'hasUnpaidFines' => $user->hasUnpaidFines(),
                'pendingBookIds' => $activeBorrowings->where('status', Borrowing::STATUS_PENDING)->pluck('book_id')->values(),
                'approvedBookIds' => $activeBorrowings->where('status', Borrowing::STATUS_APPROVED)->pluck('book_id')->values(),
                'approvedBorrowings' => $activeBorrowings
                    ->where('status', Borrowing::STATUS_APPROVED)
                    ->map(fn (Borrowing $borrowing) => [
                        'book_id' => $borrowing->book_id,
                        'borrowing_id' => $borrowing->id,
                        'return_status' => $borrowing->return_status,
                    ])
                    ->values(),
            ],
        ]);
    }
}
