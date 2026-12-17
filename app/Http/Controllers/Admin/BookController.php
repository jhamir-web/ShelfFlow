<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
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
        $archived = (string) $request->query('archived', 'active');
        if (! in_array($archived, ['active', 'archived'], true)) {
            $archived = 'active';
        }

        $inventory = Book::query()
            ->whereNull('archived_at')
            ->selectRaw(
                'COUNT(*) as total_titles, COALESCE(SUM(available_copies), 0) as available_copies, '.
                'COALESCE(SUM(CASE WHEN available_copies = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_titles'
            )
            ->first();

        $books = Book::query()
            ->select([
                'id', 'title', 'isbn', 'author', 'publisher', 'publication_year',
                'category_id', 'description', 'cover_image', 'cover_image_mime',
                'total_copies', 'available_copies', 'archived_at', 'created_at', 'updated_at',
            ])
            ->with('category:id,name')
            ->when(
                $archived === 'archived',
                fn ($query) => $query->whereNotNull('archived_at'),
                fn ($query) => $query->whereNull('archived_at'),
            )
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
                'archived' => $archived,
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
            'remove_cover_image' => ['sometimes', 'boolean'],
        ], $this->coverValidationMessages());

        unset($validated['remove_cover_image']);

        if (! $request->hasFile('cover_image')) {
            $book = Book::create($validated);

            if (! $book->exists) {
                throw new RuntimeException('The book could not be created.');
            }

            return back()->with('success', 'Book added successfully.');
        }

        $storedPath = null;

        try {
            $file = $request->file('cover_image');
            $path = $file->storePublicly('book-covers', 'public');

            if (! is_string($path)) {
                throw new RuntimeException('The public filesystem did not store the uploaded cover.');
            }

            $storedPath = $path;
            $validated['cover_image'] = $storedPath;
            $validated['cover_image_mime'] = $file->getMimeType();
            $validated['cover_image_data'] = null;

            $book = Book::create($validated);

            if (! $book->exists) {
                throw new RuntimeException('The book could not be created.');
            }
        } catch (Throwable $exception) {
            $this->deleteCoverFile($storedPath);
            report($exception);

            return back()->with('error', self::coverUploadError());
        }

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
            'remove_cover_image' => ['sometimes', 'boolean'],
        ], $this->coverValidationMessages());

        $previousPath = $book->cover_image;
        $removeCover = (bool) ($validated['remove_cover_image'] ?? false);
        unset($validated['remove_cover_image']);

        if (! $request->hasFile('cover_image')) {
            if ($removeCover) {
                $validated['cover_image'] = null;
                $validated['cover_image_mime'] = null;
                $validated['cover_image_data'] = null;
            } else {
                unset($validated['cover_image'], $validated['cover_image_mime'], $validated['cover_image_data']);
            }

            if (! $book->update($validated)) {
                throw new RuntimeException('The book could not be updated.');
            }

            if ($removeCover) {
                $this->deleteCoverFile($previousPath);
            }

            return back()->with('success', 'Book updated successfully.');
        }

        $storedPath = null;

        try {
            $file = $request->file('cover_image');
            $path = $file->storePublicly('book-covers', 'public');

            if (! is_string($path)) {
                throw new RuntimeException('The public filesystem did not store the uploaded cover.');
            }

            $storedPath = $path;
            $validated['cover_image'] = $storedPath;
            $validated['cover_image_mime'] = $file->getMimeType();
            $validated['cover_image_data'] = null;

            if (! $book->update($validated)) {
                throw new RuntimeException('The book could not be updated.');
            }
        } catch (Throwable $exception) {
            $this->deleteCoverFile($storedPath);
            report($exception);

            return back()->with('error', self::coverUploadError());
        }

        if ($previousPath !== $storedPath) {
            $this->deleteCoverFile($previousPath);
        }

        return back()->with('success', 'Book updated successfully.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $result = DB::transaction(function () use ($book) {
            $lockedBook = Book::query()
                ->whereKey($book->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBook->hasBorrowingHistory()) {
                if (! $lockedBook->update(['archived_at' => now()])) {
                    throw new RuntimeException('The book could not be archived.');
                }

                return [
                    'archived' => true,
                    'cover_path' => null,
                ];
            }

            $coverPath = $lockedBook->cover_image;
            if (! $lockedBook->delete()) {
                throw new RuntimeException('The book could not be deleted.');
            }

            return [
                'archived' => false,
                'cover_path' => $coverPath,
            ];
        });

        if ($result['archived']) {
            return back()->with('success', 'Book archived from the active catalog. Borrowing and payment history was preserved.');
        }

        $this->deleteCoverFile($result['cover_path']);

        return back()->with('success', 'Book deleted successfully.');
    }

    public function restore(Book $book): RedirectResponse
    {
        if ($book->archived_at === null) {
            return back()->withErrors([
                'archive' => 'This book is already in the active catalog.',
            ]);
        }

        if (! $book->update(['archived_at' => null])) {
            throw new RuntimeException('The book could not be restored.');
        }

        return back()->with('success', 'Book restored to the active catalog.');
    }

    /**
     * @return array<string, string>
     */
    private function coverValidationMessages(): array
    {
        return [
            'cover_image.image' => 'The cover must be a valid image.',
            'cover_image.mimes' => 'The cover image must be JPG, PNG, or WEBP.',
            'cover_image.max' => 'The cover image must not exceed 5 MB.',
        ];
    }

    private static function coverUploadError(): string
    {
        return 'Unable to upload the book cover. Please check the image and try again.';
    }

    private function deleteCoverFile(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'book-covers/')) {
            return;
        }

        try {
            $disk = Storage::disk('public');

            if ($disk->fileExists($path) && ! $disk->delete($path)) {
                report(new RuntimeException("Unable to delete the replaced book cover at {$path}."));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
