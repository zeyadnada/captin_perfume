<?php

namespace App\Http\Requests\Coupon;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Coupon::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Coupon::normalizeCode((string) $this->input('code', '')),
            'is_active' => $this->boolean('is_active'),
            'min_order_amount' => $this->filled('min_order_amount') ? $this->input('min_order_amount') : null,
            'usage_limit' => $this->filled('usage_limit') ? $this->input('usage_limit') : null,
            'usage_limit_per_customer' => $this->filled('usage_limit_per_customer') ? $this->input('usage_limit_per_customer') : null,
            'starts_at' => $this->filled('starts_at') ? $this->input('starts_at') : null,
            'expires_at' => $this->filled('expires_at') ? $this->input('expires_at') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->couponRules();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function couponRules(?int $ignoreId = null): array
    {
        $unique = Rule::unique('coupons', 'code');

        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }

        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', $unique],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => [
                'required',
                'numeric',
                'gt:0',
                Rule::when(
                    $this->input('type') === CouponType::Percentage->value,
                    ['max:100'],
                ),
            ],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_customer' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => [
                'nullable',
                'date',
                Rule::when($this->filled('starts_at'), ['after:starts_at']),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
