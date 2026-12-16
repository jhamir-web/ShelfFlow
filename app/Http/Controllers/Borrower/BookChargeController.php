<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\BookCharge;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookChargeController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');

        $charges = $user->bookCharges()
            ->select(['id', 'user_id', 'book_id', 'charge_type', 'amount', 'reason', 'status', 'paid_at'])
            ->with([
                'book:id,title,author,isbn',
                'payment:id,charge_id,receipt_number,paid_at,payment_reference',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $outstandingBalance = (float) $user->bookCharges()
            ->where('status', BookCharge::STATUS_UNPAID)
            ->sum('amount');

        return Inertia::render('borrower/Charges/Index', [
            'charges' => $charges,
            'outstandingBalance' => $outstandingBalance,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }
}
