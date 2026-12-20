<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            // Eager load so the table can show the account name without an
            // extra query per row. The :id,name,email list limits the columns.
            ->with('user:id,name,email')
            // when() runs the callback only if the first argument is truthy.
            // An empty search string is falsy, so the filter is skipped.
            ->when($request->string('search')->trim()->value(), function ($query, string $search): void {
                // Nested where() groups the OR conditions. Without the group,
                // orWhere() could match rows that ignore later filters.
                $query->where(function ($query) use ($search): void {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(
                // tryFrom() returns the enum or null. from() would throw on a
                // junk status query string, so the filter is ignored instead.
                $request->filled('status') && OrderStatus::tryFrom($request->string('status')->value()),
                fn ($query) => $query->where('status', $request->string('status')->value()),
            )
            ->latest('placed_at')
            ->paginate(20)
            // Keep search and status on the pagination links.
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            // cases() is every OrderStatus, used to build the filter dropdown.
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        // Implicit binding already loaded $order from {order:order_number}.
        $this->authorize('view', $order);

        $order->load(['items', 'user:id,name,email']);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        try {
            // from() turns the validated string back into OrderStatus.
            // The Form Request already confirmed the string is a real status.
            $orders->transition($order, OrderStatus::from($request->validated('status')));
        } catch (OrderException $exception) {
            // Illegal transition or missing stock. Stay on the order page.
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', __('admin.flash.order_status_updated'));
    }
}
