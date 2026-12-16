<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\BorrowingLifecycleBroadcaster;
use App\Services\FineStatusBroadcaster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FineController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $fines = Fine::query()
            ->with([
                'user:id,name,email',
                'borrowing:id,book_id,borrower_name,borrower_email,due_date,returned_at',
                'borrowing.book:id,title,isbn',
                'recorder:id,name',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('borrowing', fn ($bq) => $bq->where('borrower_name', 'like', "%{$search}%")->orWhere('borrower_email', 'like', "%{$search}%"))
                        ->orWhereHas('borrowing.book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Fines/Index', [
            'fines' => $fines,
            'summary' => [
                'totalUnpaid' => (float) Fine::where('status', Fine::STATUS_UNPAID)->sum('amount'),
                'totalPaid' => (float) Fine::where('status', Fine::STATUS_PAID)->sum('amount'),
            ],
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function markPaid(
        Request $request,
        Fine $fine,
        FineStatusBroadcaster $realtime,
        BorrowingLifecycleBroadcaster $sidebarRealtime,
    ): RedirectResponse {
        if ($fine->status === Fine::STATUS_PAID) {
            return back()->withErrors([
                'fine' => 'This fine has already been marked as paid.',
            ]);
        }

        DB::transaction(function () use ($fine, $request) {
            $lockedFine = Fine::query()
                ->whereKey($fine->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedFine->status !== Fine::STATUS_UNPAID) {
                throw ValidationException::withMessages([
                    'fine' => 'This fine has already been marked as paid.',
                ]);
            }

            $lockedFine->update([
                'status' => Fine::STATUS_PAID,
                'paid_at' => now(),
                'recorded_by' => $request->user()->id,
            ]);
        });

        $fine->refresh();
        $realtime->broadcast($fine);
        $sidebarRealtime->broadcastSidebarCountsChanged('fine_paid');

        return back()->with('success', 'Fine payment recorded successfully.');
    }
}
