<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateAccountRequest extends FormRequest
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
        // A stolen session should not be enough to change the login email or
        // password. Name and phone can still be updated without it.
        $changingCredentials = $this->filled('password')
            || strcasecmp((string) $this->input('email'), (string) $this->user()?->email) !== 0;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'current_password' => [$changingCredentials ? 'required' : 'nullable', 'string', 'current_password'],
        ];
    }
}
