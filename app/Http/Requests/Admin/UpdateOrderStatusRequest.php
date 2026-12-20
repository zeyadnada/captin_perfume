<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an admin status change for one order.
 *
 * Laravel runs authorize() before rules(). A false result is a 403.
 * Failed rules redirect back with errors. The controller only runs if both pass.
 *
 * The Form Request checks permission and that the posted value is a real
 * status. OrderService still rejects illegal transitions after locking the row.
 */
class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // route('order') is the Order already resolved by route model binding.
        $order = $this->route('order');

        // can() asks OrderPolicy::update(). ?-> skips the call if there is no user.
        return $order instanceof Order
            && ($this->user()?->can('update', $order) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Rule::enum() accepts only a value defined on OrderStatus,
            // such as 'processing'. It does not check whether this order
            // is allowed to move there. That is OrderService's job.
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ];
    }
}
