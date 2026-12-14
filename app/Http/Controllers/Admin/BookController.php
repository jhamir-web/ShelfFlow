<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id', '');
        $availability = $request->query('availability', '');

        $inventory = Book::query()
            ->selectRaw(
                'COUNT(*) as total_titles, COALESCE(SUM(available_copies), 0) as available_copies, '.
                'COALESCE(SUM(CASE WHEN available_copies = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_titles'
            )
            ->first();

        $books = Book::query()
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
            ->when($availability === 'available', function ($query) {
                $query->where('available_copies', '>', 0);
            })
            ->when($availability === 'unavailable', function ($query) {
                $query->where('available_copies', '=', 0);
            })
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Books/Index', [
            'books' => $books,
            'inventory' => [
                'total_titles' => (int) $inventory->total_titles,
                'available_copies' => (int) $inventory->available_copies,
                'borrowed_copies' => Borrowing::query()
                    ->where('status', Borrowing::STATUS_APPROVED)
                    ->whereNull('returned_at')
                    ->count(),
                'out_of_stock_titles' => (int) $inventory->out_of_stock_titles,
            ],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'availability' => (string) $availability,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'string', 'max:50', 'unique:books,isbn'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:'.(date('Y') + 1)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'available_copies' => ['required', 'integer', 'min:0', 'lte:total_copies'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $validated['cover_image_data'] = file_get_contents($file->getRealPath());
            $validated['cover_image_mime'] = $file->getMimeType();
            $validated['cover_image'] = null;
        }

        Book::create($validated);

        return back()->with('success', 'Book added successfully.');
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'string', 'max:50', Rule::unique('books', 'isbn')->ignore($book->id)],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:'.(date('Y') + 1)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'available_copies' => ['required', 'integer', 'min:0', 'lte:total_copies'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $validated['cover_image_data'] = file_get_contents($file->getRealPath());
            $validated['cover_image_mime'] = $file->getMimeType();
            $validated['cover_image'] = null;
        } else {
            unset($validated['cover_image']);
        }

        $book->update($validated);

        return back()->with('success', 'Book updated successfully.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->hasActiveBorrowings()) {
            return back()->withErrors([
                'delete' => 'Cannot delete a book with active borrowing records.',
            ]);
        }

        $book->delete();

        return back()->with('success', 'Book deleted successfully.');
    }
}
