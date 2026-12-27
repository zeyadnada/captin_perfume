<?php

namespace App\Listeners;

use App\Enums\Permission;
use App\Events\OrderPlaced;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use App\Support\NotificationRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

#[DeleteWhenMissingModels]
class SendOrderPlacedNotifications implements ShouldQueue
{
    public function __construct(private readonly NotificationRecipients $recipients) {}

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['items', 'user']);

        $this->recipients->notifyOrderCustomer($order, new OrderPlacedNotification($order, $event->locale));
        $this->recipients->notifyStaff(Permission::OrdersView, new NewOrderNotification($order, $event->locale));
    }
}
