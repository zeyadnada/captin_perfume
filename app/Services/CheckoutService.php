<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Events\StockBecameLow;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Places a cash-on-delivery order from the session cart.
 *
 * Cart add/update only *checks* available stock. Checkout is the first moment
 * we reserve units, so two shoppers cannot both buy the last bottle.
 *
 * A snapshot is a copy of live data frozen on the order. Catalog names, SKUs,
 * prices, and the typed address can change later; the order must still show
 * what was bought and where it should be delivered.
 */
class CheckoutService
{
    public const SESSION_LAST_ORDER_KEY = 'checkout.last_order_number';

    public function __construct(
        private readonly Cart $cart,
        private readonly AddressService $addresses,
        private readonly CouponService $coupons,
    ) {}

    /**
     * @param  array{
     *     first_name: string,
     *     last_name: string,
     *     email: string,
     *     phone: string,
     *     address_line1: string,
     *     address_line2?: string|null,
     *     city: string,
     *     state: string,
     *     postal_code: string,
     *     country: string,
     *     notes?: string|null
     * }  $customer
     */
    public function place(array $customer, ?User $user = null, bool $saveAddress = false): Order
    {
        $raw = $this->cart->raw();

        if ($raw === []) {
            throw new CheckoutException(__('storefront.checkout.cart_empty'));
        }

        // Order, items, and reservation must succeed or fail together.
        $order = DB::transaction(function () use ($customer, $user, $raw, $saveAddress): Order {
            $variantIds = array_keys($raw);
            sort($variantIds);

            // Lock in a stable id order so concurrent checkouts cannot deadlock.
            // lockForUpdate holds these rows until the transaction commits, so a
            // second shopper cannot reserve the same last units at the same time.
            $variants = ProductVariant::query()
                ->with([
                    'product.brand:id,is_active',
                    'product.category:id,is_active',
                ])
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $stocks = ProductVariantStock::query()
                ->whereIn('product_variant_id', $variantIds)
                ->orderBy('product_variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_variant_id');

            $lines = [];
            $subtotal = 0.0;

            foreach ($raw as $variantId => $quantity) {
                $variant = $variants->get($variantId);
                $stock = $stocks->get($variantId);

                // Re-check after the lock. Cart/form validation ran earlier and
                // another checkout may have reserved stock in between.
                if (! $variant || ! $this->cart->isSellable($variant) || ! $stock) {
                    throw new CheckoutException(__('storefront.checkout.cart_changed'));
                }

                $available = $stock->availableQuantity();

                if ($quantity > $available) {
                    throw new CheckoutException(__('storefront.checkout.cart_changed'));
                }

                // Capture the live price now; it is stored on the order item below.
                $unitPrice = (float) $variant->price;
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $lines[] = [
                    'variant' => $variant,
                    'stock' => $stock,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            // Phase 5: shipping and tax stay 0. Real rates belong in Phase 6.
            $shippingAmount = 0.0;
            $taxAmount = 0.0;

            // Re-check the session coupon under lock. Preview on the checkout
            // page is not enough: another shopper may have used the last code
            // while this form was open. A CouponException rolls the transaction back.
            $appliedCoupon = $this->coupons->lockForCheckout(
                $subtotal,
                $user,
                (string) $customer['email'],
            );

            $discountAmount = $appliedCoupon['discount'] ?? 0.0;
            $total = round($subtotal - $discountAmount + $shippingAmount + $taxAmount, 2);

            // Customer + address snapshot. Guests have no user row, and a saved
            // address can be edited later, so delivery details are copied onto
            // the order. user_id is null for guests. Logged-in shoppers are linked,
            // but the snapshot still wins if they later change their profile or book.
            $order = Order::query()->create([
                'order_number' => $this->uniqueOrderNumber(),
                'user_id' => $user?->id,
                'status' => OrderStatus::Pending,
                'payment_method' => PaymentMethod::CashOnDelivery,
                'payment_status' => PaymentStatus::Pending,
                'first_name' => $customer['first_name'],
                'last_name' => $customer['last_name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'],
                'address_line1' => $customer['address_line1'],
                'address_line2' => $customer['address_line2'] ?? null,
                'city' => $customer['city'],
                'state' => $customer['state'],
                'postal_code' => $customer['postal_code'],
                'country' => $customer['country'],
                'notes' => $customer['notes'] ?? null,
                'subtotal' => $subtotal,
                'shipping_amount' => $shippingAmount,
                'tax_amount' => $taxAmount,
                'coupon_id' => $appliedCoupon['coupon']->id ?? null,
                'coupon_code' => $appliedCoupon['coupon']->code ?? null,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'placed_at' => now(),
            ]);

            foreach ($lines as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                /** @var ProductVariantStock $stock */
                $stock = $line['stock'];

                // Line snapshot. product_id / product_variant_id link to today's
                // catalog. product_name, variant_sku, variant_label, and unit_price
                // freeze what the shopper bought. If the catalog row is later
                // renamed, repriced, or deleted (FKs become null), the order line
                // still has a readable name, SKU, size, and paid price.
                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_sku' => $variant->sku,
                    'variant_label' => $variant->display_name,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                // Hold the units. Physical quantity stays until fulfillment (Phase 6).
                // availableQuantity() is quantity - reserved_quantity, so other
                // shoppers cannot buy these reserved bottles.
                $wasLow = $stock->isLowStock();
                $stock->increment('reserved_quantity', $line['quantity']);
                // Held until this transaction commits.
                StockBecameLow::dispatchIfCrossed($stock, $wasLow);
            }

            // Address book is separate from the order snapshot. Saving is optional
            // and only for logged-in customers who checked "Save this address".
            if ($appliedCoupon) {
                $this->coupons->redeem(
                    $appliedCoupon['coupon'],
                    $order,
                    $discountAmount,
                    $user,
                    (string) $customer['email'],
                );
            }

            if ($user && $saveAddress) {
                $this->addresses->saveFromCheckout($user, $customer);
            }

            return $order->load('items');
        });

        // Clear only after the transaction commits, so a failed checkout keeps the cart.
        $this->cart->clear();
        $this->coupons->forget();

        // Listeners send the customer and staff notifications in the background.
        OrderPlaced::dispatch($order);

        return $order;
    }

    public function canViewConfirmation(Order $order, ?User $user = null): bool
    {
        // The session that just placed the order may view it (needed for guests).
        if (session(self::SESSION_LAST_ORDER_KEY) === $order->order_number) {
            return true;
        }

        // A logged-in customer may reopen their own confirmation later.
        return $user !== null && $order->user_id === $user->id;
    }

    /**
     * Drop guest confirmation access from this browser session.
     *
     * Login regenerates the session id but keeps stored values. Without this,
     * the next person on a shared browser could open the previous guest order.
     */
    public function forgetConfirmationAccess(): void
    {
        session()->forget(self::SESSION_LAST_ORDER_KEY);
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $orderNumber = 'CP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}
