<?php

namespace App\Notifications;

use App\Models\Order;

class NewOrderNotification extends StoreNotification
{
    public function __construct(public readonly Order $order, string $locale)
    {
        parent::__construct($locale);
    }

    protected function key(): string
    {
        return 'admin.notifications.messages.new_order';
    }

    protected function params(): array
    {
        return [
            'number' => $this->order->order_number,
            'customer' => $this->order->customerName(),
            'total' => number_format((float) $this->order->total, 2),
        ];
    }

    protected function url(): string
    {
        return route('admin.orders.show', $this->order, false);
    }

    protected function kind(): string
    {
        return 'order';
    }
}
