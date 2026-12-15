<?php

namespace App\Services;

use App\Events\BorrowingStatusChanged;
use Throwable;

class BorrowingLifecycleBroadcaster
{
    public function broadcast(
        string $activity,
        int $borrowingId,
        int $borrowerId,
        int $bookId,
        string $bookTitle,
        string $status,
        string $returnStatus,
        int $availableCopies,
        ?string $borrowerName = null,
    ): void {
        try {
            event(new BorrowingStatusChanged(
                activity: $activity,
                borrowingId: $borrowingId,
                borrowerId: $borrowerId,
                bookId: $bookId,
                bookTitle: $bookTitle,
                status: $status,
                returnStatus: $returnStatus,
                availableCopies: $availableCopies,
                borrowerName: $borrowerName,
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
