<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

class OrderStatusChangedNotification extends StoreNotification
{
    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $status,
        string $locale,
    ) {
        parent::__construct($locale);
    }

    public function via(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->customerMail($notifiable, $this->order->customerName(), 'storefront.notifications.mail.view_order');
    }

    protected function key(): string
    {
        return 'storefront.notifications.messages.order_'.$this->status->value;
    }

    protected function params(): array
    {
        return ['number' => $this->order->order_number];
    }

    protected function url(): string
    {
        return route('account.orders.show', $this->order, false);
    }

    protected function kind(): string
    {
        return 'order';
    }
}
