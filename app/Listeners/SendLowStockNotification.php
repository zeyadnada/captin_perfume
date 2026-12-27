<?php

namespace App\Listeners;

use App\Enums\Permission;
use App\Events\StockBecameLow;
use App\Notifications\LowStockNotification;
use App\Support\NotificationRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

#[DeleteWhenMissingModels]
class SendLowStockNotification implements ShouldQueue
{
    public function __construct(private readonly NotificationRecipients $recipients) {}

    public function handle(StockBecameLow $event): void
    {
        $stock = $event->stock->loadMissing('variant.product');

        if ($stock->variant?->product === null) {
            return;
        }

        $this->recipients->notifyStaff(
            Permission::InventoryView,
            new LowStockNotification($stock, $event->available, $event->locale),
        );
    }
}
