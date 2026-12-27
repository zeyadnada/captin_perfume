<?php

namespace App\Notifications;

use App\Models\ProductVariantStock;

class LowStockNotification extends StoreNotification
{
    public function __construct(
        public readonly ProductVariantStock $stock,
        public readonly int $available,
        string $locale,
    ) {
        parent::__construct($locale);
    }

    protected function key(): string
    {
        return 'admin.notifications.messages.low_stock';
    }

    protected function params(): array
    {
        $variant = $this->stock->variant;

        return [
            'product' => (string) $variant?->product?->name,
            'variant' => (string) $variant?->display_name,
            'available' => $this->available,
        ];
    }

    protected function url(): string
    {
        // The stock edit page needs inventory.update, so link to the list.
        return route('admin.inventory.index', [], false);
    }

    protected function kind(): string
    {
        return 'stock';
    }
}
