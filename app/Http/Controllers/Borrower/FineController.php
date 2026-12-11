<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FineController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');

        $fines = $user->fines()
            ->with(['borrowing:id,book_id,due_date,returned_at', 'borrowing.book:id,title,author,isbn'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $outstandingBalance = (float) $user->fines()
            ->where('status', Fine::STATUS_UNPAID)
            ->sum('amount');

        return Inertia::render('borrower/Fines/Index', [
            'fines' => $fines,
            'outstandingBalance' => $outstandingBalance,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }
}
