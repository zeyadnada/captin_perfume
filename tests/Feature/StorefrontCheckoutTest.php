<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\User;
use App\Services\CheckoutService;
use App\Support\Cart;

function createCheckoutCatalogVariant(array $productAttributes = [], array $variantAttributes = [], array $stockAttributes = []): ProductVariant
{
    $brand = Brand::factory()->create([
        'name' => $productAttributes['brand_name'] ?? 'Checkout Brand',
        'slug' => $productAttributes['brand_slug'] ?? 'checkout-brand-'.uniqid(),
        'is_active' => true,
    ]);

    $category = Category::factory()->create([
        'name' => $productAttributes['category_name'] ?? 'Checkout Category',
        'slug' => $productAttributes['category_slug'] ?? 'checkout-category-'.uniqid(),
        'is_active' => true,
    ]);

    unset(
        $productAttributes['brand_name'],
        $productAttributes['brand_slug'],
        $productAttributes['category_name'],
        $productAttributes['category_slug'],
    );

    $product = Product::factory()->create(array_merge([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Checkout Perfume',
        'slug' => 'checkout-perfume-'.uniqid(),
        'sku' => 'CHK-'.uniqid(),
        'is_active' => true,
    ], $productAttributes));

    $variant = ProductVariant::factory()->create(array_merge([
        'product_id' => $product->id,
        'volume' => 50,
        'volume_unit' => 'ml',
        'price' => 80.00,
        'is_active' => true,
    ], $variantAttributes));

    ProductVariantStock::factory()->create(array_merge([
        'product_variant_id' => $variant->id,
        'quantity' => 10,
        'reserved_quantity' => 0,
        'low_stock_threshold' => 2,
    ], $stockAttributes));

    return $variant->fresh(['product.brand', 'product.category', 'stock']);
}

function checkoutPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Nour',
        'last_name' => 'Hassan',
        'country' => 'Egypt',
        'address_line1' => '12 Nile Street',
        'address_line2' => 'Apt 4',
        'city' => 'Cairo',
        'state' => 'Cairo',
        'postal_code' => '11511',
        'phone' => '01000000000',
        'email' => 'nour@example.com',
        'notes' => 'Leave at the door',
        'terms' => '1',
    ], $overrides);
}

it('redirects guests with an empty cart away from checkout', function () {
    $this->get(route('checkout.create'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('error', __('storefront.checkout.cart_empty'));
});

it('shows the checkout page for a guest with items in the cart', function () {
    $variant = createCheckoutCatalogVariant([
        'name' => 'Checkout Rose',
        'slug' => 'checkout-rose',
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->get(route('checkout.create'))
        ->assertOk()
        ->assertSee(__('storefront.checkout.title'))
        ->assertSee('Checkout Rose')
        ->assertSee('$160.00')
        ->assertSee(__('storefront.checkout.cash_on_delivery'))
        ->assertSee(__('storefront.checkout.place_order'))
        ->assertDontSee('name="company"', false);
});

it('links the cart and mini-cart to checkout', function () {
    $variant = createCheckoutCatalogVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSee(route('checkout.create'), false)
        ->assertDontSee(__('storefront.cart.checkout_coming_soon'));
});

it('places a guest cash-on-delivery order, reserves stock, and clears the cart', function () {
    $variant = createCheckoutCatalogVariant([
        'name' => 'Guest Order Perfume',
        'slug' => 'guest-order-perfume',
    ], [
        'price' => 75.00,
        'sku' => 'GUEST-50',
    ], [
        'quantity' => 5,
        'reserved_quantity' => 0,
    ]);

    $response = $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->post(route('checkout.store'), checkoutPayload());

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->user_id)->toBeNull()
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_method)->toBe(PaymentMethod::CashOnDelivery)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->email)->toBe('nour@example.com')
        ->and((float) $order->subtotal)->toBe(150.00)
        ->and((float) $order->shipping_amount)->toBe(0.00)
        ->and((float) $order->total)->toBe(150.00)
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->product_name)->toBe('Guest Order Perfume')
        ->and($order->items->first()->variant_sku)->toBe('GUEST-50')
        ->and($order->items->first()->quantity)->toBe(2);

    $response->assertRedirect(route('checkout.success', $order))
        ->assertSessionHas(CheckoutService::SESSION_LAST_ORDER_KEY, $order->order_number)
        ->assertSessionMissing(Cart::SESSION_KEY);

    expect($variant->stock()->first()->reserved_quantity)->toBe(2)
        ->and($variant->stock()->first()->quantity)->toBe(5)
        ->and($variant->stock()->first()->availableQuantity())->toBe(3);
});

it('stores the logged-in customer on the order and prefills checkout fields', function () {
    $user = User::factory()->create([
        'name' => 'Sara Ali',
        'email' => 'sara@example.com',
        'phone' => '01111111111',
    ]);
    $variant = createCheckoutCatalogVariant();

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->get(route('checkout.create'))
        ->assertOk()
        ->assertSee('value="Sara"', false)
        ->assertSee('value="Ali"', false)
        ->assertSee('value="sara@example.com"', false)
        ->assertSee('value="01111111111"', false);

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), checkoutPayload([
            'first_name' => 'Sara',
            'last_name' => 'Ali',
            'email' => 'sara@example.com',
            'phone' => '01111111111',
        ]))
        ->assertRedirect();

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->user_id)->toBe($user->id);
});

it('rejects checkout when stock is no longer sufficient', function () {
    $variant = createCheckoutCatalogVariant([], [], [
        'quantity' => 2,
        'reserved_quantity' => 0,
    ]);

    $variant->stock->update(['quantity' => 1]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->from(route('checkout.create'))
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors('cart');

    expect(Order::query()->count())->toBe(0)
        ->and($variant->stock()->first()->reserved_quantity)->toBe(0);
});

it('rejects checkout when a cart variant is no longer sellable', function () {
    $variant = createCheckoutCatalogVariant();
    $variant->update(['is_active' => false]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->from(route('checkout.create'))
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors('cart');

    expect(Order::query()->count())->toBe(0);
});

it('requires the terms checkbox before placing an order', function () {
    $variant = createCheckoutCatalogVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->from(route('checkout.create'))
        ->post(route('checkout.store'), checkoutPayload(['terms' => null]))
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors('terms');

    expect(Order::query()->count())->toBe(0);
});

it('shows the confirmation page to the guest who placed the order', function () {
    $variant = createCheckoutCatalogVariant([
        'name' => 'Confirm Perfume',
        'slug' => 'confirm-perfume',
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), checkoutPayload());

    $order = Order::query()->first();

    $this->get(route('checkout.success', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Confirm Perfume')
        ->assertSee(__('storefront.checkout.success_heading'));
});

it('hides the confirmation page from other visitors', function () {
    $order = Order::factory()->create([
        'order_number' => 'CP-20261219-SECRET',
    ]);

    $this->get(route('checkout.success', $order))
        ->assertNotFound();
});

it('lets the owning customer reopen the confirmation page', function () {
    $user = User::factory()->create();
    $order = Order::factory()->forUser($user)->create();

    $this->actingAs($user)
        ->get(route('checkout.success', $order))
        ->assertOk()
        ->assertSee($order->order_number);
});
