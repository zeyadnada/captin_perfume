<?php

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use App\Services\CouponService;
use App\Support\Cart;

function applyCheckoutCoupon(string $code)
{
    return test()->post(route('checkout.coupon.store'), ['code' => $code]);
}

it('applies a percentage coupon on checkout and snapshots the discount on the order', function () {
    $variant = createCheckoutCatalogVariant([], ['price' => 80.00]);
    $coupon = Coupon::factory()->create([
        'code' => 'SAVE10',
        'type' => CouponType::Percentage,
        'value' => 10,
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]]);

    applyCheckoutCoupon('save10')
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas(CouponService::SESSION_KEY, 'SAVE10');

    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertSee('SAVE10')
        ->assertSee('$16.00')
        ->assertSee('$144.00');

    $this->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect();

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->coupon_id)->toBe($coupon->id)
        ->and($order->coupon_code)->toBe('SAVE10')
        ->and((float) $order->subtotal)->toBe(160.00)
        ->and((float) $order->discount_amount)->toBe(16.00)
        ->and((float) $order->total)->toBe(144.00)
        ->and($coupon->fresh()->times_used)->toBe(1)
        ->and(CouponRedemption::query()->count())->toBe(1)
        ->and(session()->missing(CouponService::SESSION_KEY))->toBeTrue();
});

it('applies a fixed coupon and caps the discount at the subtotal', function () {
    $variant = createCheckoutCatalogVariant([], ['price' => 20.00]);
    Coupon::factory()->fixed(50)->create(['code' => 'FLAT50']);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('FLAT50')->assertRedirect(route('checkout.create'));

    $this->post(route('checkout.store'), checkoutPayload())->assertRedirect();

    $order = Order::query()->first();

    expect((float) $order->discount_amount)->toBe(20.00)
        ->and((float) $order->total)->toBe(0.00);
});

it('removes an applied coupon from checkout', function () {
    $variant = createCheckoutCatalogVariant();
    Coupon::factory()->create(['code' => 'SAVE10']);

    $this->withSession([
        Cart::SESSION_KEY => [$variant->id => 1],
        CouponService::SESSION_KEY => 'SAVE10',
    ]);

    $this->delete(route('checkout.coupon.destroy'))
        ->assertRedirect(route('checkout.create'))
        ->assertSessionMissing(CouponService::SESSION_KEY);

    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertSee(__('storefront.checkout.coupon_apply'))
        ->assertDontSee('$8.00');
});

it('rejects an unknown inactive expired or below-minimum coupon', function (array $attributes, string $messageKey) {
    $variant = createCheckoutCatalogVariant([], ['price' => 40.00]);
    Coupon::factory()->create(array_merge(['code' => 'SAVE10'], $attributes));

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('SAVE10')
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas('error', __($messageKey, ['amount' => '100.00']));

    expect(session()->missing(CouponService::SESSION_KEY))->toBeTrue();
})->with([
    'inactive' => [['is_active' => false], 'storefront.checkout.coupon_inactive'],
    'expired' => [['expires_at' => now()->subDay()], 'storefront.checkout.coupon_expired'],
    'not started' => [['starts_at' => now()->addDay()], 'storefront.checkout.coupon_not_started'],
    'min order' => [['min_order_amount' => 100], 'storefront.checkout.coupon_min_order'],
]);

it('rejects an unknown coupon code', function () {
    $variant = createCheckoutCatalogVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('MISSING')
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas('error', __('storefront.checkout.coupon_invalid'));
});

it('enforces the global usage limit at apply and place order', function () {
    $variant = createCheckoutCatalogVariant();
    Coupon::factory()->create([
        'code' => 'ONCE',
        'usage_limit' => 1,
        'times_used' => 1,
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('ONCE')
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas('error', __('storefront.checkout.coupon_usage_limit'));
});

it('enforces the per-customer limit for a logged-in customer', function () {
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $variant = createCheckoutCatalogVariant();
    $coupon = Coupon::factory()->create([
        'code' => 'ONEUSE',
        'usage_limit_per_customer' => 1,
        'times_used' => 1,
    ]);
    $order = Order::factory()->forUser($user)->create([
        'email' => 'sara@example.com',
        'coupon_id' => $coupon->id,
        'coupon_code' => 'ONEUSE',
    ]);
    CouponRedemption::query()->create([
        'coupon_id' => $coupon->id,
        'order_id' => $order->id,
        'user_id' => $user->id,
        'email' => 'sara@example.com',
        'discount_amount' => 8,
    ]);

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('ONEUSE')
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas('error', __('storefront.checkout.coupon_customer_limit'));
});

it('enforces the per-customer limit for a guest email at place order', function () {
    $variant = createCheckoutCatalogVariant();
    $coupon = Coupon::factory()->create([
        'code' => 'GUEST1',
        'usage_limit_per_customer' => 1,
        'times_used' => 1,
    ]);
    $previous = Order::factory()->create([
        'email' => 'nour@example.com',
        'coupon_id' => $coupon->id,
        'coupon_code' => 'GUEST1',
    ]);
    CouponRedemption::query()->create([
        'coupon_id' => $coupon->id,
        'order_id' => $previous->id,
        'user_id' => null,
        'email' => 'nour@example.com',
        'discount_amount' => 8,
    ]);

    $this->withSession([
        Cart::SESSION_KEY => [$variant->id => 1],
        CouponService::SESSION_KEY => 'GUEST1',
    ]);

    $this->from(route('checkout.create'))
        ->post(route('checkout.store'), checkoutPayload(['email' => 'nour@example.com']))
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas('error', __('storefront.checkout.coupon_customer_limit'));

    expect(Order::query()->count())->toBe(1)
        ->and($coupon->fresh()->times_used)->toBe(1);
});

it('lets a logged-in customer place an order with a coupon', function () {
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $variant = createCheckoutCatalogVariant([], ['price' => 80.00]);
    Coupon::factory()->create(['code' => 'SAVE10', 'value' => 10]);

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('SAVE10')->assertRedirect(route('checkout.create'));

    $this->actingAs($user)
        ->post(route('checkout.store'), checkoutPayload([
            'email' => 'sara@example.com',
        ]))
        ->assertRedirect();

    $order = Order::query()->where('user_id', $user->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->coupon_code)->toBe('SAVE10')
        ->and((float) $order->discount_amount)->toBe(8.00)
        ->and(CouponRedemption::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('drops a session coupon on checkout when the cart no longer meets the minimum', function () {
    $variant = createCheckoutCatalogVariant([], ['price' => 40.00]);
    Coupon::factory()->create([
        'code' => 'MIN100',
        'min_order_amount' => 100,
    ]);

    $this->withSession([
        Cart::SESSION_KEY => [$variant->id => 1],
        CouponService::SESSION_KEY => 'MIN100',
    ])->get(route('checkout.create'))
        ->assertOk()
        ->assertSee(__('storefront.checkout.coupon_min_order', ['amount' => '100.00']))
        ->assertSessionMissing(CouponService::SESSION_KEY);
});

it('restores coupon usage when an order is cancelled', function () {
    $variant = createCheckoutCatalogVariant([], ['price' => 80.00], ['quantity' => 5]);
    $coupon = Coupon::factory()->create([
        'code' => 'SAVE10',
        'usage_limit_per_customer' => 1,
    ]);

    $this->withSession([
        Cart::SESSION_KEY => [$variant->id => 1],
        CouponService::SESSION_KEY => 'SAVE10',
    ]);

    $this->post(route('checkout.store'), checkoutPayload())->assertRedirect();

    $order = Order::query()->first();

    expect($coupon->fresh()->times_used)->toBe(1)
        ->and(CouponRedemption::query()->count())->toBe(1);

    actingAsAdmin();

    $this->patch(route('admin.orders.status', $order), [
        'status' => OrderStatus::Cancelled->value,
    ])->assertRedirect(route('admin.orders.show', $order));

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->coupon_code)->toBe('SAVE10')
        ->and((float) $order->fresh()->discount_amount)->toBe(8.00)
        ->and($coupon->fresh()->times_used)->toBe(0)
        ->and(CouponRedemption::query()->count())->toBe(0);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    applyCheckoutCoupon('SAVE10')
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas(CouponService::SESSION_KEY, 'SAVE10');
});
