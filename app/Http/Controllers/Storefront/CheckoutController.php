<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Storefront checkout: show the form, place the order, then show confirmation.
 *
 * Guests and logged-in customers share these routes. Order writes live in
 * CheckoutService; this controller only handles HTTP, session, and redirects.
 */
class CheckoutController extends Controller
{
    public function create(Cart $cart): View|RedirectResponse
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

        return view('storefront.checkout.index', [
            'title' => __('storefront.checkout.title'),
            'items' => $items,
            'subtotal' => round($items->sum(fn ($item) => $item->lineTotal()), 2),
            // Prefill is a convenience. The order later stores whatever the form submits.
            'prefill' => $this->prefillFromUser($user),
        ]);
    }

    public function store(PlaceOrderRequest $request, CheckoutService $checkout): RedirectResponse
    {
        try {
            // terms is a checkbox only; it is not a column on the order.
            // except() already returns an array in Laravel 13.
            $order = $checkout->place(
                $request->safe()->except('terms'),
                $request->user(),
            );
        } catch (CheckoutException $exception) {
            // Stock or availability changed after the form was shown.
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
