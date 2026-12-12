<?php

namespace App\Http\Requests\Storefront;

use App\Support\Cart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates "add to cart" from the PDP before Cart::add() runs.
 *
 * Basic rules check shape; withValidator() enforces catalog + stock rules
 * (including quantity already sitting in the session cart).
 */
class StoreCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Public storefront — guests may add to cart.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Extra checks that need the Cart helper / stock math.
     * Runs after the basic rules pass.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Don't stack custom errors on top of failed basic rules.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Cart $cart */
            $cart = $this->container->make(Cart::class);
            $variantId = (int) $this->input('variant_id');
            $quantity = (int) $this->input('quantity');
            $variant = $cart->findSellableVariant($variantId);

            // Inactive / out-of-catalog / missing product chain.
            if (! $variant) {
                $validator->errors()->add('variant_id', __('storefront.cart.unavailable'));

                return;
            }

            $available = $cart->availableQuantityFor($variant);

            if ($available < 1) {
                $validator->errors()->add('quantity', __('storefront.cart.out_of_stock'));

                return;
            }

            // Existing cart qty + new qty must fit available stock.
            $requested = $cart->quantity($variantId) + $quantity;

            if ($requested > $available) {
                $validator->errors()->add(
                    'quantity',
                    __('storefront.cart.insufficient_stock', ['available' => $available])
                );
            }
        });
    }
}
