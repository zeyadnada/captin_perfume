<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

class OrderPlacedNotification extends StoreNotification
{
    public function __construct(public readonly Order $order, string $locale)
    {
        parent::__construct($locale);
    }

    public function via(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $details = $this->order->items->map(fn ($item): string => __('storefront.notifications.mail.order_item', [
            'quantity' => $item->quantity,
            'product' => $item->product_name,
            'variant' => $item->variant_label,
        ], $this->locale))->values()->all();

        $details[] = __('storefront.notifications.mail.order_total', [
            'total' => number_format((float) $this->order->total, 2),
        ], $this->locale);

        return $this->customerMail($notifiable, $this->order->customerName(), 'storefront.notifications.mail.view_order', $details);
    }

    protected function key(): string
    {
        return 'storefront.notifications.messages.order_placed';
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
