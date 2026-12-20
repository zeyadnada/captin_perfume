<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\ProductVariantStockMovement;
use App\Models\User;

function createReservedAdminOrder(?User $customer = null, int $quantity = 2, int $stockQuantity = 10): array
{
    $brand = Brand::factory()->create(['is_active' => true]);
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Admin Order Perfume',
        'is_active' => true,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'volume' => 50,
        'volume_unit' => 'ml',
        'price' => 80.00,
        'sku' => 'ADM-'.uniqid(),
        'is_active' => true,
    ]);
    ProductVariantStock::factory()->create([
        'product_variant_id' => $variant->id,
        'quantity' => $stockQuantity,
        'reserved_quantity' => $quantity,
        'low_stock_threshold' => 1,
    ]);

    $order = Order::factory()->create([
        'user_id' => $customer?->id,
        'status' => OrderStatus::Pending,
        'payment_status' => PaymentStatus::Pending,
        'first_name' => $customer ? 'Sara' : 'Guest',
        'last_name' => $customer ? 'Ali' : 'Buyer',
        'email' => $customer?->email ?? 'guest@example.com',
        'subtotal' => 80 * $quantity,
        'total' => 80 * $quantity,
    ]);

    OrderItem::factory()->forVariant($variant->load('product'), $quantity)->create([
        'order_id' => $order->id,
    ]);

    return [$order->fresh(['items']), $variant->fresh('stock')];
}

it('lists guest and customer orders for an admin', function () {
    actingAsAdmin();
    [$guestOrder] = createReservedAdminOrder();
    $customer = User::factory()->create(['email' => 'customer-order@example.com']);
    [$customerOrder] = createReservedAdminOrder($customer);

    $this->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee($guestOrder->order_number)
        ->assertSee($customerOrder->order_number)
        ->assertSee(__('admin.orders.guest'));
});

it('filters orders by status and search', function () {
    actingAsAdmin();
    [$pending] = createReservedAdminOrder();
    [$processing] = createReservedAdminOrder();
    $processing->update(['status' => OrderStatus::Processing]);

    $this->get(route('admin.orders.index', ['status' => OrderStatus::Processing->value]))
        ->assertOk()
        ->assertSee($processing->order_number)
        ->assertDontSee($pending->order_number);

    $this->get(route('admin.orders.index', ['search' => $pending->order_number]))
        ->assertOk()
        ->assertSee($pending->order_number)
        ->assertDontSee($processing->order_number);
});

it('shows an order snapshot to an admin', function () {
    actingAsAdmin();
    [$order] = createReservedAdminOrder();

    $this->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Admin Order Perfume')
        ->assertSee(__('admin.orders.actions.processing'))
        ->assertSee(__('admin.orders.actions.cancelled'));
});

it('forbids order screens without orders.view', function () {
    actingAsAdminWithout(Permission::OrdersView);
    [$order] = createReservedAdminOrder();

    $this->get(route('admin.orders.index'))->assertForbidden();
    $this->get(route('admin.orders.show', $order))->assertForbidden();
});

it('forbids status updates without orders.update', function () {
    actingAsAdminWithout(Permission::OrdersUpdate);
    [$order] = createReservedAdminOrder();

    $this->patch(route('admin.orders.status', $order), [
        'status' => OrderStatus::Processing->value,
    ])->assertForbidden();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('moves a pending order to processing', function () {
    actingAsAdmin();
    [$order, $variant] = createReservedAdminOrder();

    $this->patch(route('admin.orders.status', $order), [
        'status' => OrderStatus::Processing->value,
    ])->assertRedirect(route('admin.orders.show', $order));

    expect($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($variant->stock()->first()->reserved_quantity)->toBe(2)
        ->and($variant->stock()->first()->quantity)->toBe(10);
});

it('rejects an illegal status skip and leaves stock unchanged', function () {
    actingAsAdmin();
    [$order, $variant] = createReservedAdminOrder();

    $this->from(route('admin.orders.show', $order))
        ->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Shipped->value,
        ])
        ->assertRedirect(route('admin.orders.show', $order))
        ->assertSessionHas('error', __('admin.orders.invalid_transition'));

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($variant->stock()->first()->quantity)->toBe(10)
        ->and($variant->stock()->first()->reserved_quantity)->toBe(2);
});

it('cancels a pending order and releases reserved stock', function () {
    actingAsAdmin();
    [$order, $variant] = createReservedAdminOrder();

    $this->patch(route('admin.orders.status', $order), [
        'status' => OrderStatus::Cancelled->value,
    ])->assertRedirect(route('admin.orders.show', $order));

    $stock = $variant->stock()->first();

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($stock->quantity)->toBe(10)
        ->and($stock->reserved_quantity)->toBe(0)
        ->and(ProductVariantStockMovement::query()->where('reference_id', $order->id)->count())->toBe(0);
});

it('ships a processing order, deducts stock, and writes a movement', function () {
    actingAsAdmin();
    [$order, $variant] = createReservedAdminOrder();
    $order->update(['status' => OrderStatus::Processing]);

    $this->patch(route('admin.orders.status', $order), [
        'status' => OrderStatus::Shipped->value,
    ])->assertRedirect(route('admin.orders.show', $order));

    $stock = $variant->stock()->first();
    $movement = ProductVariantStockMovement::query()
        ->where('reference_type', 'order')
        ->where('reference_id', $order->id)
        ->first();

    expect($order->fresh()->status)->toBe(OrderStatus::Shipped)
        ->and($stock->quantity)->toBe(8)
        ->and($stock->reserved_quantity)->toBe(0)
        ->and($movement)->not->toBeNull()
        ->and($movement->type)->toBe('out')
        ->and($movement->quantity)->toBe(2)
        ->and($movement->balance_after)->toBe(8);
});

it('marks a shipped cash-on-delivery order as paid when delivered', function () {
    actingAsAdmin();
    [$order] = createReservedAdminOrder();
    $order->update(['status' => OrderStatus::Shipped]);

    $this->patch(route('admin.orders.status', $order), [
        'status' => OrderStatus::Delivered->value,
    ])->assertRedirect(route('admin.orders.show', $order));

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid);
});

it('fails fulfillment when the reserved stock row is missing', function () {
    actingAsAdmin();
    [$order, $variant] = createReservedAdminOrder();
    $order->update(['status' => OrderStatus::Processing]);
    $variant->stock()->delete();

    $this->from(route('admin.orders.show', $order))
        ->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Shipped->value,
        ])
        ->assertRedirect(route('admin.orders.show', $order))
        ->assertSessionHas('error', __('admin.orders.stock_unavailable'));

    expect($order->fresh()->status)->toBe(OrderStatus::Processing);
});
