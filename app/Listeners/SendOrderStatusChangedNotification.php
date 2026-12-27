<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Notifications\OrderStatusChangedNotification;
use App\Support\NotificationRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

#[DeleteWhenMissingModels]
class SendOrderStatusChangedNotification implements ShouldQueue
{
    public function __construct(private readonly NotificationRecipients $recipients) {}

    public function shouldQueue(OrderStatusChanged $event): bool
    {
        // Processing is an internal step, so the customer is not notified.
        return in_array($event->status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled], true);
    }

    public function handle(OrderStatusChanged $event): void
    {
        $this->recipients->notifyOrderCustomer(
            $event->order,
            new OrderStatusChangedNotification($event->order, $event->status, $event->locale),
        );
    }
}
