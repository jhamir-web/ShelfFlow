<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCharge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookChargeController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $charges = BookCharge::query()
            ->with([
                'user:id,name,email',
                'book:id,title,isbn',
                'borrowing:id,borrower_name,borrower_email',
                'recorder:id,name',
                'paidBy:id,name',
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

    public function markPaid(Request $request, BookCharge $charge): RedirectResponse
    {
        if ($charge->status === BookCharge::STATUS_PAID) {
            return back()->withErrors([
                'charge' => 'This charge has already been paid.',
            ]);
        }

        $charge->update([
            'status' => BookCharge::STATUS_PAID,
            'paid_at' => now(),
            'paid_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Book charge payment recorded successfully.');
    }
}

