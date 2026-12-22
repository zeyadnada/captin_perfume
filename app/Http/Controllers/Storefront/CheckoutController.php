<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CheckoutException;
use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ApplyCouponRequest;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;

/**
 * Storefront checkout: show the form, place the order, then show confirmation.
 *
 * Guests and logged-in customers share these routes. Order writes live in
 * CheckoutService; this controller only handles HTTP, session, and redirects.
 */
class CheckoutController extends Controller
{
    public function create(Cart $cart, CouponService $coupons): View|RedirectResponse
    {
        // Live cart lines: names and prices come from the catalog, not from a snapshot.
        $items = $cart->content();

        // Checkout is only for a non-empty cart. Send the shopper back to cart.
        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', __('storefront.checkout.cart_empty'));
        }

        /** @var User|null $user */
        $user = auth()->user();

        $addresses = $user
            ? $user->addresses()->orderByDesc('is_default')->latest()->get()
            : collect();

        $subtotal = round($items->sum(fn ($item) => $item->lineTotal()), 2);
        $applied = null;
        $couponError = null;

        try {
            $applied = $coupons->appliedPreview($subtotal, $user);
        } catch (CouponException $exception) {
            $couponError = $exception->getMessage();
        }

        $discount = $applied['discount'] ?? 0.0;

        return view('storefront.checkout.index', [
            'title' => __('storefront.checkout.title'),
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => round($subtotal - $discount, 2),
            'appliedCoupon' => $applied['coupon'] ?? null,
            'couponError' => $couponError,
            // Prefill is a convenience. The order later stores whatever the form submits.
            'prefill' => $this->prefillCheckout($user, $addresses),
            'addresses' => $addresses,
        ]);
    }

    public function applyCoupon(ApplyCouponRequest $request, Cart $cart, CouponService $coupons): RedirectResponse
    {
        $items = $cart->content();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', __('storefront.checkout.cart_empty'));
        }

        $subtotal = round($items->sum(fn ($item) => $item->lineTotal()), 2);

        try {
            $coupons->preview($request->validated('code'), $subtotal, $request->user());
        } catch (CouponException $exception) {
            return redirect()
                ->route('checkout.create')
                ->with('error', $exception->getMessage());
        }

        $coupons->remember($request->validated('code'));

        return redirect()
            ->route('checkout.create')
            ->with('success', __('storefront.flash.coupon_applied'));
    }

    public function removeCoupon(CouponService $coupons): RedirectResponse
    {
        $coupons->forget();

        return redirect()
            ->route('checkout.create')
            ->with('success', __('storefront.flash.coupon_removed'));
    }

    public function store(PlaceOrderRequest $request, CheckoutService $checkout): RedirectResponse
    {
        try {
            // terms and save_address are checkboxes only; they are not order columns.
            // except() already returns an array in Laravel 13.
            $order = $checkout->place(
                $request->safe()->except(['terms', 'save_address']),
                $request->user(),
                $request->boolean('save_address'),
            );
        } catch (CheckoutException $exception) {
            // Stock or availability changed after the form was shown.
            return redirect()
                ->route($exception->redirectRoute)
                ->with('error', $exception->getMessage());
        } catch (CouponException $exception) {
            return redirect()
                ->route($exception->redirectRoute)
                ->with('error', $exception->getMessage());
        }

        // Guests have no account. Remember this order in the session so they
        // can open the confirmation page after the redirect.
        $request->session()->put(CheckoutService::SESSION_LAST_ORDER_KEY, $order->order_number);

        return redirect()
            ->route('checkout.success', $order)
            ->with('success', __('storefront.flash.order_placed'));
    }

    public function success(Order $order, CheckoutService $checkout): View
    {
        // 404 if this visitor did not just place the order and does not own it.
        // That keeps a guessed order number from exposing another shopper's details.
        abort_unless($checkout->canViewConfirmation($order, auth()->user()), 404);

        // Confirmation reads snapshot columns (product_name, variant_label, prices),
        // so later catalog edits do not change what this page shows.
        $order->load('items');

        return view('storefront.checkout.success', [
            'title' => __('storefront.checkout.success_title'),
            'order' => $order,
        ]);
    }

    /**
     * Prefill from the default saved address when the customer has one.
     * Otherwise split the account name and use the profile email/phone.
     *
     * @param  Collection<int, Address>  $addresses
     * @return array<string, string|null>
     */
    private function prefillCheckout(?User $user, Collection $addresses): array
    {
        if (! $user) {
            return [];
        }

        $prefill = $this->prefillFromUser($user);
        $default = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        if ($default) {
            $prefill = array_merge($prefill, $default->toCheckoutPrefill());
        }

        return $prefill;
    }

    /**
     * Split the account name into first/last for the checkout form.
     *
     * @return array<string, string|null>
     */
    private function prefillFromUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $name = trim($user->name);
        $parts = preg_split('/\s+/', $name, 2) ?: [];

        return [
            'first_name' => $parts[0] ?? '',
            'last_name' => $parts[1] ?? '',
            'email' => $user->email,
            'phone' => $user->phone,
        ];
    }
}
