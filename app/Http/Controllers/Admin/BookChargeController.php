<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCharge;
use App\Models\BookChargePayment;
use App\Services\BorrowingLifecycleBroadcaster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookChargeController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $charges = BookCharge::query()
            ->select([
                'id', 'borrowing_id', 'user_id', 'book_id', 'charge_type', 'amount', 'reason',
                'inspection_notes', 'status', 'paid_at', 'recorded_by', 'paid_by', 'created_at',
            ])
            ->with([
                'user:id,name,email',
                'book:id,title,isbn',
                'borrowing:id,borrower_name,borrower_email',
                'recorder:id,name',
                'paidBy:id,name',
                'payment:id,charge_id,receipt_number,paid_at',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('borrowing', fn ($bq) => $bq->where('borrower_name', 'like', "%{$search}%")->orWhere('borrower_email', 'like', "%{$search}%"))
                        ->orWhereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Charges/Index', [
            'charges' => $charges,
            'summary' => [
                'totalUnpaid' => (float) BookCharge::where('status', BookCharge::STATUS_UNPAID)->sum('amount'),
                'totalPaid' => (float) BookCharge::where('status', BookCharge::STATUS_PAID)->sum('amount'),
            ],
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function markPaid(Request $request, BookCharge $charge, BorrowingLifecycleBroadcaster $realtime): RedirectResponse
    {
        $validated = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);
        $reference = trim((string) ($validated['payment_reference'] ?? '')) ?: null;

        DB::transaction(function () use ($charge, $request, $reference) {
            $lockedCharge = BookCharge::query()
                ->whereKey($charge->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCharge->status !== BookCharge::STATUS_UNPAID || $lockedCharge->payment()->exists()) {
                throw ValidationException::withMessages([
                    'charge' => 'This charge has already been paid.',
                ]);
            }

            $paidAt = now();
            BookChargePayment::create([
                'charge_id' => $lockedCharge->id,
                'user_id' => $lockedCharge->user_id,
                'paid_by' => $request->user()->id,
                'receipt_number' => sprintf('SF-%s-%06d', $paidAt->format('Ymd'), $lockedCharge->id),
                'amount' => $lockedCharge->amount,
                'payment_reference' => $reference,
                'paid_at' => $paidAt,
            ]);

            $lockedCharge->update([
                'status' => BookCharge::STATUS_PAID,
                'paid_at' => $paidAt,
                'paid_by' => $request->user()->id,
            ]);
        });

        if ($charge->user_id !== null) {
            $realtime->broadcastBookChargePaymentConfirmed($charge->id, $charge->user_id);
        }

        $realtime->broadcastSidebarCountsChanged('charge_paid');

        return back()->with('success', 'Book charge payment recorded successfully.');
    }
}
