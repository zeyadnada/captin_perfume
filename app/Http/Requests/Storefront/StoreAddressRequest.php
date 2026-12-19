<?php

namespace App\Http\Requests\Storefront;

use App\Models\Address;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a new address-book entry for the logged-in customer.
 *
 * The controller receives only validated fields. Authorization runs here so a
 * guest or unauthorized user never reaches AddressService.
 */
class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Any authenticated customer may add an address to their own book.
        return $this->user()?->can('create', Address::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:50'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Unchecked checkboxes are omitted from the POST body. boolean()
        // turns a missing is_default into false so the rule can run.
        $this->merge([
            'is_default' => $this->boolean('is_default'),
        ]);
    }
}
