<?php

namespace App\Services;

use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Validates, applies, and records store-wide discount codes.
 *
 * Checkout preview and place-order share this class so the shopper cannot
 * see one total and be charged another. Usage is counted only when the
 * order is written, and restored if that order is later cancelled.
 */
class CouponService
{
    public const SESSION_KEY = 'checkout.coupon_code';

    public function sessionCode(): ?string
    {
        $code = Session::get(self::SESSION_KEY);

        return is_string($code) && $code !== '' ? Coupon::normalizeCode($code) : null;
    }

    public function remember(string $code): void
    {
        Session::put(self::SESSION_KEY, Coupon::normalizeCode($code));
    }

    public function forget(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function findByCode(string $code): ?Coupon
    {
        return Coupon::query()
            ->where('code', Coupon::normalizeCode($code))
            ->first();
    }

    /**
     * Preview a code against the current cart. Guests have not typed an
     * email yet, so per-customer limits wait until place-order unless the
     * shopper is already logged in.
     *
     * @return array{coupon: Coupon, discount: float}
     */
    public function preview(string $code, float $subtotal, ?User $user = null): array
    {
        $coupon = $this->findByCode($code);

        if (! $coupon) {
            throw new CouponException(__('storefront.checkout.coupon_invalid'));
        }

        $this->assertEligible(
            $coupon,
            $subtotal,
            $user,
            $user?->email,
            checkPerCustomer: $user !== null,
        );

        return [
            'coupon' => $coupon,
            'discount' => $coupon->discountFor($subtotal),
        ];
    }

    /**
     * Re-check the session coupon for the checkout page. Drop it when the
     * cart changed and the code is no longer valid.
     *
     * @return array{coupon: Coupon, discount: float}|null
     */
    public function appliedPreview(float $subtotal, ?User $user = null): ?array
    {
        $code = $this->sessionCode();

        if ($code === null) {
            return null;
        }

        try {
            return $this->preview($code, $subtotal, $user);
        } catch (CouponException $exception) {
            $this->forget();

            throw $exception;
        }
    }

    /**
     * Lock the live coupon row and confirm it can still be used. Call this
     * inside the checkout transaction after the cart subtotal is known.
     *
     * lockForUpdate holds the coupon until commit, so two shoppers cannot
     * both consume the last remaining use.
     *
     * @return array{coupon: Coupon, discount: float}|null
     */
    public function lockForCheckout(float $subtotal, ?User $user, string $email): ?array
    {
        $code = $this->sessionCode();

        if ($code === null) {
            return null;
        }

        $coupon = Coupon::query()
            ->where('code', $code)
            ->lockForUpdate()
            ->first();

        if (! $coupon) {
            throw new CouponException(__('storefront.checkout.coupon_invalid'));
        }

        $this->assertEligible($coupon, $subtotal, $user, $email, checkPerCustomer: true);

        return [
            'coupon' => $coupon,
            'discount' => $coupon->discountFor($subtotal),
        ];
    }

    public function redeem(Coupon $coupon, Order $order, float $discount, ?User $user, string $email): void
    {
        $coupon->increment('times_used');

        CouponRedemption::query()->create([
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'user_id' => $user?->id,
            'email' => $this->normalizeEmail($email),
            'discount_amount' => $discount,
        ]);
    }

    /**
     * Cancel returns the coupon use. The order keeps coupon_code and
     * discount_amount so history still shows what was applied.
     */
    public function restoreForOrder(Order $order): void
    {
        $redemption = CouponRedemption::query()
            ->where('order_id', $order->id)
            ->lockForUpdate()
            ->first();

        if (! $redemption) {
            return;
        }

        $coupon = Coupon::withTrashed()
            ->whereKey($redemption->coupon_id)
            ->lockForUpdate()
            ->first();

        if ($coupon && $coupon->times_used > 0) {
            $coupon->decrement('times_used');
        }

        $redemption->delete();
    }

    public function assertEligible(
        Coupon $coupon,
        float $subtotal,
        ?User $user,
        ?string $email,
        bool $checkPerCustomer,
    ): void {
        if (! $coupon->is_active) {
            throw new CouponException(__('storefront.checkout.coupon_inactive'));
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw new CouponException(__('storefront.checkout.coupon_not_started'));
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            throw new CouponException(__('storefront.checkout.coupon_expired'));
        }

        if ($coupon->min_order_amount !== null && $subtotal < (float) $coupon->min_order_amount) {
            throw new CouponException(__('storefront.checkout.coupon_min_order', [
                'amount' => number_format((float) $coupon->min_order_amount, 2),
            ]));
        }

        if ($coupon->usage_limit !== null && $coupon->times_used >= $coupon->usage_limit) {
            throw new CouponException(__('storefront.checkout.coupon_usage_limit'));
        }

        if ($checkPerCustomer && $coupon->usage_limit_per_customer !== null) {
            $used = $this->customerUsageCount($coupon, $user, $email);

            if ($used >= $coupon->usage_limit_per_customer) {
                throw new CouponException(__('storefront.checkout.coupon_customer_limit'));
            }
        }
    }

    private function customerUsageCount(Coupon $coupon, ?User $user, ?string $email): int
    {
        $normalizedEmail = $email !== null && $email !== ''
            ? $this->normalizeEmail($email)
            : null;

        if (! $user && ! $normalizedEmail) {
            return 0;
        }

        return CouponRedemption::query()
            ->where('coupon_id', $coupon->id)
            ->where(function ($query) use ($user, $normalizedEmail): void {
                if ($user) {
                    $query->where('user_id', $user->id);
                }

                if ($normalizedEmail) {
                    $method = $user ? 'orWhere' : 'where';
                    $query->{$method}('email', $normalizedEmail);
                }
            })
            ->count();
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
