<?php

namespace App\Http\Requests\Storefront;

use App\Models\Address;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates an edit to an existing address-book entry.
 *
 * Route model binding loads the address by id. This request still checks that
 * the logged-in customer owns that row before any update runs.
 */
class UpdateAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $address = $this->route('address');

        // A guessed id must not let one customer edit another customer's address.
        return $address instanceof Address
            && ($this->user()?->can('update', $address) ?? false);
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
