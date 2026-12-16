<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class FineStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly int $fineId,
        public readonly int $borrowerId,
        public readonly string $status,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("App.Models.User.{$this->borrowerId}")];
    }

    public function broadcastAs(): string
    {
        return 'fine.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'activity' => 'fine_paid',
            'fine_id' => $this->fineId,
            'status' => $this->status,
        ];
    }
}
