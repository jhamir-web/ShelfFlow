<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class BookChargePaymentConfirmed implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly int $chargeId,
        public readonly int $borrowerId,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("App.Models.User.{$this->borrowerId}")];
    }

    public function broadcastAs(): string
    {
        return 'book.charge.payment.confirmed';
    }

    public function broadcastWith(): array
    {
        return [
            'activity' => 'book_charge_paid',
            'charge_id' => $this->chargeId,
        ];
    }
}
