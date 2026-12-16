<?php

namespace App\Services;

use App\Events\FineStatusChanged;
use App\Models\Fine;
use Throwable;

class FineStatusBroadcaster
{
    public function broadcast(Fine $fine): void
    {
        try {
            event(new FineStatusChanged($fine->id, $fine->user_id, $fine->status));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
