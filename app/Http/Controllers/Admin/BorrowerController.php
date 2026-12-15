<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCharge;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Notification;
use App\Models\User;
use App\Services\BorrowerAccountDeletionService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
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

    public function destroy(Request $request, User $borrower, BorrowerAccountDeletionService $deletion): RedirectResponse
    {
        if ($borrower->id === $request->user()->id) {
            return back()->withErrors([
                'borrower' => 'You cannot delete your own account from borrower management.',
            ]);
        }

        if (! $borrower->isBorrower()) {
            return back()->withErrors([
                'borrower' => 'Only borrower accounts can be deleted here.',
            ]);
        }

        $deletion->delete($borrower);

        return to_route('admin.borrowers.index')->with('success', 'Borrower account deleted successfully.');
    }

    public function resetPassword(Request $request, User $borrower, NotificationService $notifications): RedirectResponse
    {
        if (! $borrower->isBorrower() || $borrower->id === $request->user()->id) {
            abort(404);
        }

        $validated = $request->validate([
            'temporary_password' => ['nullable', 'string', Password::defaults()],
        ]);

        $temporaryPassword = $validated['temporary_password'] ?? Str::password(24);

        DB::transaction(function () use ($borrower, $temporaryPassword, $notifications) {
            $lockedBorrower = User::query()->whereKey($borrower->id)->lockForUpdate()->firstOrFail();
            $lockedBorrower->forceFill([
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $lockedBorrower->id)->delete();
            }

            $notifications->notify(
                $lockedBorrower,
                Notification::TYPE_SECURITY_PASSWORD_RESET,
                'Password reset by administrator',
                'Your password has been reset by the library administrator. Please log in and change your temporary password.'
            );
        });

        return back()
            ->with('success', 'The borrower password was reset. Share the temporary password securely.')
            ->with('temporaryPassword', Crypt::encryptString($temporaryPassword));
    }
}

