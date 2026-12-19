<?php

namespace App\Http\Requests\Storefront;

use App\Support\Cart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates the checkout form before an order is placed.
 *
 * Guests and customers may both submit this form. Contact and address fields
 * are copied onto the order (a snapshot). Logged-in customers may also ask to
 * save those fields into their address book.
 */
class PlaceOrderRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'terms' => ['accepted'],
            // Only logged-in customers can persist an address. Guests ignore this.
            'save_address' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'save_address' => $this->boolean('save_address'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Skip cart checks if the form fields already failed.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Cart $cart */
            $cart = $this->container->make(Cart::class);
            $raw = $cart->raw();

            if ($raw === []) {
                $validator->errors()->add('cart', __('storefront.checkout.cart_empty'));

                return;
            }

            // Early check so the shopper sees a form error. This does not lock
            // stock. CheckoutService re-checks under lockForUpdate before reserving.
            foreach ($raw as $variantId => $quantity) {
                $variant = $cart->findSellableVariant($variantId);

                if (! $variant) {
                    $validator->errors()->add('cart', __('storefront.checkout.cart_changed'));

                    return;
                }

                if ($quantity > $cart->availableQuantityFor($variant)) {
                    $validator->errors()->add('cart', __('storefront.checkout.cart_changed'));

                    return;
                }
            }
        });
    }
}
