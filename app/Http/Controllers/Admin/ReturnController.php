<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Services\BorrowingLifecycleBroadcaster;
use App\Services\NotificationService;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ReturnController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = (string) $request->query('filter', 'requested');
        $search = trim((string) $request->query('search', ''));

        $borrowings = Borrowing::query()
            ->select([
                'id', 'user_id', 'borrower_name', 'borrower_email', 'book_id', 'status',
                'return_status', 'requested_at', 'due_date', 'returned_at',
            ])
            ->with([
                'user:id,name,email',
                'book:id,title,author,isbn,available_copies,total_copies',
                'fine:id,borrowing_id,overdue_days,amount,status',
                'inspectionImages:id,borrowing_id,mime_type',
            ])
            ->whereIn('status', [Borrowing::STATUS_APPROVED, Borrowing::STATUS_RETURNED])
            ->when($filter === 'requested', fn ($q) => $q->where('status', Borrowing::STATUS_APPROVED)->where('return_status', Borrowing::RETURN_REQUESTED))
            ->when($filter === 'overdue', fn ($q) => $q->where('status', Borrowing::STATUS_APPROVED)->where('due_date', '<', now()->startOfDay()))
            ->when($filter === 'confirmed', fn ($q) => $q->where('return_status', Borrowing::RETURN_CONFIRMED))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhere('borrower_name', 'like', "%{$search}%")
                        ->orWhere('borrower_email', 'like', "%{$search}%")
                        ->orWhereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->latest('requested_at')
            ->paginate(10)
            ->through(function (Borrowing $borrowing) {
                $borrowing->setAttribute('inspection_image_urls', $borrowing->inspectionImages
                    ->map(fn ($image) => route('borrowings.inspection-images.show', $image))
                    ->all());

                return $borrowing;
            })
            ->withQueryString();

        return Inertia::render('admin/Returns/Index', [
            'borrowings' => $borrowings,
            'filters' => [
                'filter' => $filter,
                'search' => $search,
            ],
        ]);
    }

    public function confirm(
        Request $request,
        Borrowing $borrowing,
        WorkingDayCalculator $calculator,
        NotificationService $notifications,
        BorrowingLifecycleBroadcaster $realtime,
    ): RedirectResponse {
        $validated = $request->validate([
            'condition' => ['nullable', Rule::in([Borrowing::CONDITION_GOOD, Borrowing::CONDITION_DAMAGED, Borrowing::CONDITION_LOST])],
            'penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'inspection_notes' => ['nullable', 'string', 'max:1000'],
            'photos' => ['exclude_unless:condition,damaged', 'required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $condition = $validated['condition'] ?? Borrowing::CONDITION_GOOD;

        if ($condition === Borrowing::CONDITION_GOOD && isset($validated['penalty_amount']) && (float) $validated['penalty_amount'] > 0) {
            throw ValidationException::withMessages([
                'penalty_amount' => 'A book in good condition cannot receive a damage or loss charge.',
            ]);
        }

        if (in_array($condition, [Borrowing::CONDITION_DAMAGED, Borrowing::CONDITION_LOST], true)) {
            if (trim((string) ($validated['reason'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A reason or description is required for damaged or lost books.',
                ]);
            }
            if (! isset($validated['penalty_amount']) || (float) $validated['penalty_amount'] < 0) {
                throw ValidationException::withMessages([
                    'penalty_amount' => 'Please enter a valid non-negative penalty amount.',
                ]);
            }
        }

        $admin = $request->user();

        $storedImagePaths = [];

        try {
            $processed = DB::transaction(function () use ($borrowing, $admin, $calculator, $notifications, $condition, $validated, &$storedImagePaths) {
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

                if ($condition === Borrowing::CONDITION_GOOD && $lockedBook->available_copies < $lockedBook->total_copies) {
                    $lockedBook->increment('available_copies');
                }

                $returnedAt = now();

                $lockedBorrowing->update([
                    'status' => Borrowing::STATUS_RETURNED,
                    'return_status' => Borrowing::RETURN_CONFIRMED,
                    'condition' => $condition,
                    'inspection_notes' => $validated['inspection_notes'] ?? null,
                    'returned_at' => $returnedAt,
                    'returned_by' => $admin->id,
                ]);

                if ($condition === Borrowing::CONDITION_DAMAGED) {
                    foreach ($validated['photos'] as $photo) {
                        $path = $photo->store('borrowing-inspections', 'local');
                        if (! $path) {
                            throw new RuntimeException('The inspection photo could not be stored.');
                        }

                        $storedImagePaths[] = $path;
                        $lockedBorrowing->inspectionImages()->create([
                            'path' => $path,
                            'original_name' => $photo->getClientOriginalName(),
                            'mime_type' => $photo->getMimeType(),
                            'uploaded_by' => $admin->id,
                        ]);
                    }
                }

                $notifications->notify(
                    $lockedBorrowing->user_id,
                    'return_confirmed',
                    'Book Return Confirmed',
                    "Your return of \"{$lockedBook->title}\" has been confirmed (Condition: {$condition})."
                );

                if ($lockedBorrowing->due_date) {
                    $overdueDays = $calculator->countOverdueWorkingDays($lockedBorrowing->due_date, $returnedAt);

                    if ($overdueDays > 0) {
                        $fine = Fine::firstOrCreate(
                            ['borrowing_id' => $lockedBorrowing->id],
                            [
                                'user_id' => $lockedBorrowing->user_id,
                                'overdue_days' => $overdueDays,
                                'amount' => $overdueDays * (float) LibrarySetting::current()->fine_rate_per_working_day,
                                'status' => Fine::STATUS_UNPAID,
                            ],
                        );

                        $notifications->notify(
                            $lockedBorrowing->user_id,
                            'fine_recorded',
                            'Overdue Fine Recorded',
                            "An overdue fine of ₱{$fine->amount} ({$overdueDays} working days) was recorded for \"{$lockedBook->title}\".",
                            "fine:{$fine->id}"
                        );
                    }
                }

                if (in_array($condition, [Borrowing::CONDITION_DAMAGED, Borrowing::CONDITION_LOST], true)) {
                    $charge = BookCharge::firstOrCreate(
                        ['borrowing_id' => $lockedBorrowing->id],
                        [
                            'user_id' => $lockedBorrowing->user_id,
                            'book_id' => $lockedBorrowing->book_id,
                            'charge_type' => $condition === Borrowing::CONDITION_DAMAGED ? BookCharge::TYPE_DAMAGE : BookCharge::TYPE_LOST,
                            'amount' => (float) $validated['penalty_amount'],
                            'reason' => trim((string) $validated['reason']),
                            'inspection_notes' => $validated['inspection_notes'] ?? null,
                            'status' => BookCharge::STATUS_UNPAID,
                            'recorded_by' => $admin->id,
                        ],
                    );

                    $notifications->notify(
                        $lockedBorrowing->user_id,
                        'charge_recorded',
                        'Book Charge Recorded',
                        "A {$charge->charge_type} charge of ₱{$charge->amount} was recorded for \"{$lockedBook->title}\".",
                        "charge:{$charge->id}"
                    );
                }

                return [
                    'borrowing_id' => $lockedBorrowing->id,
                    'borrower_id' => $lockedBorrowing->user_id,
                    'borrower_name' => $lockedBorrowing->borrower_name,
                    'book_id' => $lockedBook->id,
                    'book_title' => $lockedBook->title,
                    'available_copies' => $lockedBook->available_copies,
                ];
            });
        } catch (Throwable $exception) {
            foreach ($storedImagePaths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    Log::warning('A failed return inspection left an orphaned photo.', [
                        'borrowing_id' => $borrowing->id,
                        'path' => $path,
                    ]);
                }
            }

            throw $exception;
        }

        $realtime->broadcast(
            activity: 'return_processed',
            borrowingId: $processed['borrowing_id'],
            borrowerId: $processed['borrower_id'],
            bookId: $processed['book_id'],
            bookTitle: $processed['book_title'],
            status: Borrowing::STATUS_RETURNED,
            returnStatus: Borrowing::RETURN_CONFIRMED,
            availableCopies: $processed['available_copies'],
            borrowerName: $processed['borrower_name'],
        );

        return back()->with('success', 'Book return confirmed successfully.');
    }
}
