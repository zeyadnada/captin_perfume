<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreCartItemRequest;
use App\Http\Requests\Storefront\UpdateCartItemRequest;
use App\Models\ProductVariant;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * HTTP entry points for the session cart.
 *
 * Business rules live in Cart + Form Requests; this class only:
 * - shows the cart page
 * - mutates the session cart
 * - returns either a redirect (full page) or JSON (AJAX mini-cart)
 */
class CartController extends Controller
{
    /** Full cart page (shopping-cart layout). */
    public function index(Cart $cart): View
    {
        $items = $cart->content();

        return view('storefront.cart.index', [
            'title' => __('storefront.cart.title'),
            'items' => $items,
            'subtotal' => round($items->sum(fn ($item) => $item->lineTotal()), 2),
        ]);
    }

    /**
     * Add from PDP.
     * - Normal form submit → redirect + flash
     * - AJAX (Accept: application/json) → mini-cart HTML, no flash
     */
    public function store(StoreCartItemRequest $request, Cart $cart): RedirectResponse|JsonResponse
    {
        $cart->add(
            (int) $request->validated('variant_id'),
            (int) $request->validated('quantity'),
        );

        if ($request->expectsJson()) {
            return $this->miniCartJsonResponse($cart);
        }

        return redirect()
            ->back()
            ->with('success', __('storefront.flash.cart_added'));
    }

    /** Change quantity from the full cart page (still redirect-based). */
    public function update(UpdateCartItemRequest $request, ProductVariant $variant, Cart $cart): RedirectResponse
    {
        if ($cart->quantity((int) $variant->getKey()) < 1) {
            return redirect()
                ->route('cart.index')
                ->with('error', __('storefront.cart.item_missing'));
        }

        $cart->update(
            (int) $variant->getKey(),
            (int) $request->validated('quantity'),
        );

        return redirect()
            ->route('cart.index')
            ->with('success', __('storefront.flash.cart_updated'));
    }

    /**
     * Remove a line.
     * - Cart page / normal request → redirect + flash
     * - Mini-cart AJAX → JSON panel refresh, sidebar stays open
     */
    public function destroy(Request $request, ProductVariant $variant, Cart $cart): RedirectResponse|JsonResponse
    {
        $cart->remove((int) $variant->getKey());

        if ($request->expectsJson()) {
            return $this->miniCartJsonResponse($cart);
        }

        return redirect()
            ->back()
            ->with('success', __('storefront.flash.cart_removed'));
    }

    /**
     * Shared AJAX payload: badge count + rendered mini-cart panel HTML
     * so the sidebar always matches the current session cart.
     */
    private function miniCartJsonResponse(Cart $cart): JsonResponse
    {
        $items = $cart->content();
        $subtotal = round($items->sum(fn ($item) => $item->lineTotal()), 2);

        return response()->json([
            'ok' => true,
            'count' => $cart->count(),
            'subtotal' => $subtotal,
            'subtotal_formatted' => '$'.number_format($subtotal, 2),
            'html' => view('storefront.partials.mini-cart-panel', [
                'cart' => $cart,
                'items' => $items,
                'subtotal' => $subtotal,
            ])->render(),
        ]);
    }
}
