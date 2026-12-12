<?php

namespace App\Support;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Session shopping cart (no DB table yet).
 *
 * Storage shape in the session:
 *   [ product_variant_id => quantity, ... ]
 *
 * Prices/images/names are NOT stored here — they are loaded live from the DB
 * when content() runs, so admin price/stock changes show up immediately.
 */
class Cart
{
    public const SESSION_KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /**
     * Read the raw session bag and normalize it to int keys/values.
     *
     * @return array<int, int>
     */
    public function raw(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $variantId => $quantity) {
            $id = (int) $variantId;
            $qty = (int) $quantity;

            // Drop invalid / zero lines so the bag stays clean.
            if ($id > 0 && $qty > 0) {
                $normalized[$id] = $qty;
            }
        }

        return $normalized;
    }

    /** Current quantity for one variant (0 if not in cart). */
    public function quantity(int $variantId): int
    {
        return $this->raw()[$variantId] ?? 0;
    }

    /** Total number of units across all lines (used by header/footer badges). */
    public function count(): int
    {
        return (int) array_sum($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * Add (or merge) quantity for a variant.
     * Validation (stock / catalog) happens in Form Requests before this runs.
     */
    public function add(int $variantId, int $quantity): void
    {
        $quantity = max(1, $quantity);
        $items = $this->raw();
        $items[$variantId] = ($items[$variantId] ?? 0) + $quantity;
        $this->put($items);
    }

    /** Replace quantity for a variant, or remove the line if quantity < 1. */
    public function update(int $variantId, int $quantity): void
    {
        $items = $this->raw();

        if ($quantity < 1) {
            unset($items[$variantId]);
        } else {
            $items[$variantId] = $quantity;
        }

        $this->put($items);
    }

    public function remove(int $variantId): void
    {
        $items = $this->raw();
        unset($items[$variantId]);
        $this->put($items);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Resolve session IDs into CartItem objects for the UI.
     *
     * Also prunes / clamps lines that are no longer sellable or exceed stock,
     * so the shopper never sees a stale/invalid cart line.
     *
     * @return Collection<int, CartItem>
     */
    public function content(): Collection
    {
        $raw = $this->raw();

        if ($raw === []) {
            return collect();
        }

        // One query for all variants in the cart (avoids N+1 in the Blade loops).
        $variants = ProductVariant::query()
            ->with([
                'stock',
                'product' => fn ($query) => $query->with([
                    'brand:id,name,slug,is_active',
                    'category:id,name,slug,is_active',
                    'images' => fn ($imageQuery) => $imageQuery->orderBy('sort_order')->orderBy('id')->limit(1),
                ]),
            ])
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        $items = collect();
        $pruned = [];

        foreach ($raw as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            // Skip deleted / inactive / out-of-catalog variants.
            if (! $variant || ! $this->isSellable($variant)) {
                continue;
            }

            $available = $variant->stock?->availableQuantity() ?? 0;

            if ($available < 1) {
                continue;
            }

            // Clamp to available stock without bumping reserved_quantity yet
            // (reservation belongs to checkout later).
            $lineQty = min($quantity, $available);
            $pruned[$variantId] = $lineQty;
            $items->push(new CartItem($variant, $lineQty, $available));
        }

        // Persist the cleaned bag if anything changed.
        if ($pruned !== $raw) {
            $this->put($pruned);
        }

        return $items->values();
    }

    public function subtotal(): float
    {
        return round($this->content()->sum(fn (CartItem $item) => $item->lineTotal()), 2);
    }

    public function availableQuantityFor(ProductVariant $variant): int
    {
        return $variant->stock?->availableQuantity() ?? 0;
    }

    /**
     * Catalog + status rules for a single variant:
     * active variant, active product, active brand, active category.
     */
    public function isSellable(ProductVariant $variant): bool
    {
        if (! $variant->is_active || $variant->trashed()) {
            return false;
        }

        $product = $variant->product;

        if (! $product || $product->trashed() || ! $product->is_active) {
            return false;
        }

        if (! $product->brand || ! $product->brand->is_active) {
            return false;
        }

        if (! $product->category || ! $product->category->is_active) {
            return false;
        }

        return true;
    }

    /**
     * Load a variant for add/update validation.
     * Returns null when the shopper must not be allowed to buy it.
     */
    public function findSellableVariant(int $variantId): ?ProductVariant
    {
        $variant = ProductVariant::query()
            ->with([
                'stock',
                'product.brand:id,is_active',
                'product.category:id,is_active',
            ])
            ->whereKey($variantId)
            ->first();

        if (! $variant || ! $this->isSellable($variant)) {
            return null;
        }

        return $variant;
    }

    /**
     * @param  array<int, int>  $items
     */
    private function put(array $items): void
    {
        $this->session->put(self::SESSION_KEY, $items);
    }
}
