<?php

namespace App\Http\Requests\Storefront;

use App\Models\ProductReview;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ProductReview::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        $this->merge([
            'title' => is_string($title) && trim($title) !== '' ? trim($title) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
