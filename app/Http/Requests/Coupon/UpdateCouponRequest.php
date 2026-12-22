<?php

namespace App\Http\Requests\Coupon;

use App\Models\Coupon;

class UpdateCouponRequest extends StoreCouponRequest
{
    public function authorize(): bool
    {
        $coupon = $this->route('coupon');

        return $coupon instanceof Coupon
            && ($this->user()?->can('update', $coupon) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $coupon = $this->route('coupon');

        return $this->couponRules($coupon instanceof Coupon ? $coupon->id : null);
    }
}
