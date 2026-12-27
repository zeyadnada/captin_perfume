<?php

namespace App\Events;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly string $locale;

    public function __construct(
        public readonly Order $order,
        // Snapshot the new status. The order may move on before the queue runs.
        public readonly OrderStatus $status,
    ) {
        $this->locale = app()->getLocale();
    }
}
