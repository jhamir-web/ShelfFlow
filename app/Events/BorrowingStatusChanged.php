<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class BorrowingStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly string $activity,
        public readonly int $borrowingId,
        public readonly int $borrowerId,
        public readonly int $bookId,
        public readonly string $bookTitle,
        public readonly string $status,
        public readonly string $returnStatus,
        public readonly int $availableCopies,
        public readonly ?string $borrowerName = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("App.Models.User.{$this->borrowerId}"),
            new PrivateChannel('admin'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'borrowing.lifecycle';
    }

    public function broadcastWith(): array
    {
        return [
            'activity' => $this->activity,
            'borrowing_id' => $this->borrowingId,
            'borrower_id' => $this->borrowerId,
            'borrower_name' => $this->borrowerName,
            'book_id' => $this->bookId,
            'book_title' => $this->bookTitle,
            'status' => $this->status,
            'return_status' => $this->returnStatus,
            'available_copies' => $this->availableCopies,
        ];
    }
}
