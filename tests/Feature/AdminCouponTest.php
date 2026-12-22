<?php

use App\Enums\CouponType;
use App\Enums\Permission;
use App\Models\Coupon;

beforeEach(fn () => actingAsAdmin());

it('lists coupons in the admin panel', function () {
    Coupon::factory()->create(['code' => 'SAVE10']);

    $this->get(route('admin.coupons.index'))
        ->assertOk()
        ->assertSee('SAVE10');
});

it('shows a view button and details modal on the coupon list', function () {
    Coupon::factory()->create(['code' => 'SAVE10']);

    $this->get(route('admin.coupons.index'))
        ->assertOk()
        ->assertSee('view-coupon-trigger', false)
        ->assertSee('coupon-details-modal', false)
        ->assertSee(__('admin.coupons.details_title'));
});

it('shows the total usage limit column with unlimited as the fallback', function () {
    Coupon::factory()->create(['code' => 'LIMITED', 'usage_limit' => 25]);
    Coupon::factory()->create(['code' => 'OPEN', 'usage_limit' => null]);

    $this->get(route('admin.coupons.index'))
        ->assertOk()
        ->assertSeeInOrder(['LIMITED', '25'])
        ->assertSee(__('admin.coupons.unlimited'));
});

it('creates a percentage coupon and stores the code in uppercase', function () {
    $this->post(route('admin.coupons.store'), [
        'code' => 'welcome10',
        'type' => CouponType::Percentage->value,
        'value' => 10,
        'min_order_amount' => 50,
        'usage_limit' => 100,
        'usage_limit_per_customer' => 1,
        'starts_at' => null,
        'expires_at' => null,
        'is_active' => 1,
    ])->assertRedirect(route('admin.coupons.index'));

    $this->assertDatabaseHas('coupons', [
        'code' => 'WELCOME10',
        'type' => CouponType::Percentage->value,
        'value' => 10,
        'min_order_amount' => 50,
        'usage_limit' => 100,
        'usage_limit_per_customer' => 1,
        'is_active' => 1,
    ]);
});

it('updates a coupon', function () {
    $coupon = Coupon::factory()->create(['code' => 'OLDCODE']);

    $this->put(route('admin.coupons.update', $coupon), [
        'code' => 'NEWCODE',
        'type' => CouponType::Fixed->value,
        'value' => 25,
        'is_active' => 1,
    ])->assertRedirect(route('admin.coupons.index'));

    expect($coupon->fresh()->code)->toBe('NEWCODE')
        ->and($coupon->fresh()->type)->toBe(CouponType::Fixed)
        ->and((float) $coupon->fresh()->value)->toBe(25.00);
});

it('rejects a percentage value above 100', function () {
    $this->post(route('admin.coupons.store'), [
        'code' => 'TOOBIG',
        'type' => CouponType::Percentage->value,
        'value' => 150,
        'is_active' => 1,
    ])->assertSessionHasErrors('value');

    expect(Coupon::query()->where('code', 'TOOBIG')->exists())->toBeFalse();
});

it('soft deletes a coupon', function () {
    $coupon = Coupon::factory()->create();

    $this->delete(route('admin.coupons.destroy', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    $this->assertSoftDeleted('coupons', ['id' => $coupon->id]);
});

it('forbids viewing coupons when coupons.view is revoked', function () {
    actingAsAdminWithout(Permission::CouponsView);

    $this->get(route('admin.coupons.index'))
        ->assertForbidden();
});

it('forbids creating a coupon when coupons.create is revoked', function () {
    actingAsAdminWithout(Permission::CouponsCreate);

    $this->post(route('admin.coupons.store'), [
        'code' => 'DENIED',
        'type' => CouponType::Percentage->value,
        'value' => 10,
        'is_active' => 1,
    ])->assertForbidden();

    expect(Coupon::query()->where('code', 'DENIED')->exists())->toBeFalse();
});
