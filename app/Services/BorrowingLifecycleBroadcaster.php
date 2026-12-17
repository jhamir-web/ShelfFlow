<?php

namespace App\Services;

use App\Events\AdminSidebarCountsChanged;
use App\Events\BookChargePaymentConfirmed;
use App\Events\BorrowingStatusChanged;
use Throwable;

class BorrowingLifecycleBroadcaster
{
    public function broadcastSidebarCountsChanged(string $activity): void
    {
        try {
            event(new AdminSidebarCountsChanged($activity));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function broadcastBookChargePaymentConfirmed(int $chargeId, int $borrowerId): void
    {
        try {
            event(new BookChargePaymentConfirmed($chargeId, $borrowerId));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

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
