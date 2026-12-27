<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Events\StockBecameLow;
use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariantStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Moves an order through the cash-on-delivery lifecycle.
 *
 * Checkout only reserves stock. This service is the first place that can
 * release that hold, deduct physical quantity, or mark payment as paid.
 * Those writes touch the order, stock rows, and the movement ledger together,
 * so they run in one transaction with row locks.
 */
class OrderService
{
    public function __construct(
        private readonly CouponService $coupons,
    ) {}

    public function transition(Order $order, OrderStatus $to): Order
    {
        // DB::transaction() commits if the closure returns, and rolls back if
        // it throws. Status, stock, and payment then stay consistent.
        $updated = DB::transaction(function () use ($order, $to): Order {
            // Reload inside the transaction. The controller's $order may be
            // stale if another admin changed it a moment ago.
            // whereKey() filters by the primary key. lockForUpdate() holds
            // the row until commit, so two admins cannot ship and cancel
            // the same order at once. firstOrFail() throws 404 if it is gone.
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->load('items');

            if (! $locked->canTransitionTo($to)) {
                throw new OrderException(__('admin.orders.invalid_transition'));
            }

            // Enum cases compare with ===. $to is OrderStatus::Cancelled,
            // not the string 'cancelled'.
            if ($to === OrderStatus::Cancelled) {
                $this->releaseReservations($locked);
                $this->coupons->restoreForOrder($locked);
            }

            if ($to === OrderStatus::Shipped) {
                $this->fulfill($locked);
            }

            $locked->status = $to;

            // Cash on delivery is collected when the order is delivered.
            if ($to === OrderStatus::Delivered) {
                $locked->payment_status = PaymentStatus::Paid;
            }

            $locked->save();

            // refresh() reloads the row after save. load() attaches items
            // again so the caller sees the committed state.
            return $locked->refresh()->load('items');
        });

        OrderStatusChanged::dispatch($updated, $to);

        return $updated;
    }

    /**
     * Cancel returns reserved units to available stock. Physical quantity
     * does not change, so the ledger is left untouched.
     */
    private function releaseReservations(Order $order): void
    {
        foreach ($this->lockedStocks($order) as $variantId => $stock) {
            $quantity = $this->quantityForVariant($order, $variantId);

            if ($stock->reserved_quantity < $quantity) {
                throw new OrderException(__('admin.orders.stock_unavailable'));
            }

            // decrement() issues UPDATE ... SET reserved_quantity = reserved_quantity - N
            // on the already locked row. It does not touch physical quantity.
            $stock->decrement('reserved_quantity', $quantity);
        }
    }

    /**
     * Shipping consumes the reservation. Manual outgoing movements cannot
     * use reserved stock, so fulfillment cannot reuse that admin form.
     */
    private function fulfill(Order $order): void
    {
        foreach ($this->lockedStocks($order) as $variantId => $stock) {
            $quantity = $this->quantityForVariant($order, $variantId);

            if ($stock->quantity < $quantity || $stock->reserved_quantity < $quantity) {
                throw new OrderException(__('admin.orders.stock_unavailable'));
            }

            $wasLow = $stock->isLowStock();
            $stock->quantity -= $quantity;
            $stock->reserved_quantity -= $quantity;
            $stock->save();
            StockBecameLow::dispatchIfCrossed($stock, $wasLow);

            // movements() is the HasMany on the stock row. create() inserts
            // the ledger line and fills product_variant_stock_id from the parent.
            $stock->movements()->create([
                'type' => 'out',
                'quantity' => $quantity,
                'reason' => __('admin.orders.fulfillment_reason', ['number' => $order->order_number]),
                'balance_after' => $stock->quantity,
                // Lets the stock history point back at this order.
                'reference_type' => 'order',
                'reference_id' => $order->id,
            ]);
        }
    }

    /**
     * @return Collection<int, ProductVariantStock>
     */
    private function lockedStocks(Order $order): Collection
    {
        // pluck() takes one column from each item. filter() drops null ids
        // when a catalog variant was deleted. unique() avoids locking twice.
        // sort() + orderBy() below lock rows in a stable id order so two
        // concurrent fulfillments cannot deadlock. values() reindexes the list.
        $variantIds = $order->items
            ->pluck('product_variant_id')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // A null variant id means the snapshot lost its catalog link. Fail
        // the transition instead of shipping or cancelling without stock.
        if ($variantIds->count() !== $order->items->pluck('product_variant_id')->unique()->count()) {
            throw new OrderException(__('admin.orders.stock_unavailable'));
        }

        $stocks = ProductVariantStock::query()
            ->whereIn('product_variant_id', $variantIds)
            ->orderBy('product_variant_id')
            ->lockForUpdate()
            ->get()
            // keyBy() indexes the collection by variant id, so the loops
            // above can look up $stocks[$variantId] instead of searching.
            ->keyBy('product_variant_id');

        if ($stocks->count() !== $variantIds->count()) {
            throw new OrderException(__('admin.orders.stock_unavailable'));
        }

        return $stocks;
    }

    private function quantityForVariant(Order $order, int $variantId): int
    {
        // Collection where() filters the already loaded items in memory.
        // It is not a database query. sum() adds the quantities for that variant.
        return (int) $order->items
            ->where('product_variant_id', $variantId)
            ->sum(fn (OrderItem $item): int => $item->quantity);
    }
}
