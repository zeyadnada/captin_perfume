<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;

/**
 * One resolved cart line for Blade / JSON rendering.
 *
 * Built by Cart::content() after loading the ProductVariant from the DB.
 * Keeps price/total helpers out of the views.
 */
class CartItem
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly int $quantity,
        public readonly int $maxQuantity, // available stock ceiling for qty steppers
    ) {}

    public function product(): Product
    {
        return $this->variant->product;
    }

    /** Live unit price from the variant (not snapshotted in session). */
    public function unitPrice(): float
    {
        return (float) $this->variant->price;
    }

    public function lineTotal(): float
    {
        return round($this->unitPrice() * $this->quantity, 2);
    }

    /** First gallery image path, or null so the UI can show a placeholder. */
    public function imagePath(): ?string
    {
        return $this->product()->images->first()?->path;
    }

    /** True when compare-at price is higher than the selling price. */
    public function hasSale(): bool
    {
        return filled($this->variant->compare_at_price)
            && (float) $this->variant->compare_at_price > $this->unitPrice();
    }
}
