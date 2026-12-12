<?php

namespace App\Http\Requests\Storefront;

use App\Models\ProductVariant;
use App\Support\Cart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates quantity changes from the full cart page.
 *
 * The variant comes from the route ({variant}), not from the form body.
 */
class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Ensure the line is still sellable and the new qty fits stock.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Cart $cart */
            $cart = $this->container->make(Cart::class);
            /** @var ProductVariant $variant */
            $variant = $this->route('variant');
            $sellable = $cart->findSellableVariant((int) $variant->getKey());

            if (! $sellable) {
                $validator->errors()->add('quantity', __('storefront.cart.unavailable'));

                return;
            }

            $available = $cart->availableQuantityFor($sellable);
            $quantity = (int) $this->input('quantity');

            if ($available < 1) {
                $validator->errors()->add('quantity', __('storefront.cart.out_of_stock'));

                return;
            }

            if ($quantity > $available) {
                $validator->errors()->add(
                    'quantity',
                    __('storefront.cart.insufficient_stock', ['available' => $available])
                );
            }
        });
    }
}
