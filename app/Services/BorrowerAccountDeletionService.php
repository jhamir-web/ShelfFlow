<?php

namespace App\Services;

use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BorrowerAccountDeletionService
{
    public function delete(User $borrower): void
    {
        $profilePhotoPath = $borrower->profile_photo_path;

        DB::transaction(function () use ($borrower) {
            $lockedBorrower = User::query()
                ->whereKey($borrower->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedBorrower->isBorrower()) {
                throw ValidationException::withMessages([
                    'account' => 'Only borrower accounts can be deleted here.',
                ]);
            }

            $activeBorrowings = Borrowing::query()
                ->where('user_id', $lockedBorrower->id)
                ->where('status', Borrowing::STATUS_APPROVED)
                ->lockForUpdate()
                ->exists();

            if ($activeBorrowings) {
                throw ValidationException::withMessages([
                    'account' => 'Please return or resolve all currently borrowed books with the library before deleting your account.',
                ]);
            }

            $pendingBorrowings = Borrowing::query()
                ->where('user_id', $lockedBorrower->id)
                ->where('status', Borrowing::STATUS_PENDING)
                ->lockForUpdate()
                ->get();

            foreach ($pendingBorrowings as $borrowing) {
                $borrowing->update([
                    'status' => Borrowing::STATUS_REJECTED,
                    'inspection_notes' => 'Closed by the system because the borrower deleted their account. The request had not been issued.',
                ]);
            }

            Borrowing::query()
                ->where('user_id', $lockedBorrower->id)
                ->where(function ($query) {
                    $query->whereNull('borrower_name')->orWhereNull('borrower_email');
                })
                ->update([
                    'borrower_name' => $lockedBorrower->name,
                    'borrower_email' => $lockedBorrower->email,
                ]);

            if (config('session.driver') === 'database' && Schema::hasTable(config('session.table'))) {
                DB::table(config('session.table'))
                    ->where('user_id', $lockedBorrower->id)
                    ->delete();
            }

            $lockedBorrower->delete();
        });

        if ($profilePhotoPath) {
            Storage::disk('public')->delete($profilePhotoPath);
        }
    }
}
