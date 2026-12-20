<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Logged-in customer order history.
 *
 * Guests have no account list. They can still open the checkout confirmation
 * page for the order they just placed.
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $orders = $request->user()
            // orders() is User::orders(), a HasMany. This query is already
            // limited to the logged-in customer, so the list cannot leak others.
            ->orders()
            ->latest('placed_at')
            ->paginate(10);

        return view('storefront.account.orders.index', [
            'title' => __('storefront.orders.title'),
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        // 404 hides another customer's order number, same as checkout confirmation.
        // abort_unless() stops with that status when the condition is false.
        // can('view', $order) calls OrderPolicy::view().
        abort_unless($request->user()?->can('view', $order) ?? false, 404);

        $order->load('items');

        return view('storefront.account.orders.show', [
            'title' => __('storefront.orders.show_title', ['number' => $order->order_number]),
            'order' => $order,
        ]);
    }
}
