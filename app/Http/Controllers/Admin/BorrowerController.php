<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $borrowers = User::query()
            ->where('role', User::ROLE_BORROWER)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->withCount([
                'borrowings as active_borrowings_count' => fn ($q) => $q->where('status', Borrowing::STATUS_APPROVED),
                'borrowings as pending_requests_count' => fn ($q) => $q->where('status', Borrowing::STATUS_PENDING),
            ])
            ->withSum(['fines as unpaid_fines_sum' => fn ($q) => $q->where('status', Fine::STATUS_UNPAID)], 'amount')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Borrowers/Index', [
            'borrowers' => $borrowers,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(User $borrower): Response
    {
        if (! $borrower->isBorrower()) {
            abort(404);
        }

        $borrowings = $borrower->borrowings()
            ->with(['book:id,title,author,isbn', 'fine:id,borrowing_id,overdue_days,amount,status'])
            ->latest('requested_at')
            ->get();

        $fines = $borrower->fines()
            ->with(['borrowing:id,book_id', 'borrowing.book:id,title,isbn'])
            ->latest()
            ->get();

        return Inertia::render('admin/Borrowers/Show', [
            'borrower' => $borrower->only(['id', 'name', 'email', 'is_active', 'created_at']),
            'borrowings' => $borrowings,
            'fines' => $fines,
            'charges' => [],
            'summary' => [
                'activeBorrowings' => $borrowings->where('status', Borrowing::STATUS_APPROVED)->count(),
                'pendingRequests' => $borrowings->where('status', Borrowing::STATUS_PENDING)->count(),
                'unpaidFines' => (float) $fines->where('status', Fine::STATUS_UNPAID)->sum('amount'),
                'unpaidCharges' => 0,
            ],
        ]);
    }

    public function toggleStatus(Request $request, User $borrower): RedirectResponse
    {
        if ($borrower->id === $request->user()->id) {
            return back()->withErrors([
                'borrower' => 'You cannot deactivate your own account.',
            ]);
        }

        if (! $borrower->isBorrower()) {
            return back()->withErrors([
                'borrower' => 'Only borrower accounts can be managed here.',
            ]);
        }

        $borrower->is_active = ! $borrower->is_active;
        $borrower->save();

        $label = $borrower->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Borrower account {$label} successfully.");
    }
}

