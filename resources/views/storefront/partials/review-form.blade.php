@php
    $formId = $formId ?? 'review-form';
    $review = $review ?? null;
    $selectedRating = (int) old('rating', $review?->rating ?? 0);
@endphp
<form method="post" action="{{ $action }}" class="review-form" id="{{ $formId }}">
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <fieldset class="mb-3">
        <legend class="fw-medium mb-2 fs-16">{{ __('storefront.reviews.rating') }}</legend>
        <div class="review-star-picker kalles-rating-result" data-review-star-picker>
            <span class="kalles-rating-result__pipe">
                @for ($star = 1; $star <= 5; $star++)
                    <label class="review-star-picker__option" for="{{ $formId }}-rating-{{ $star }}">
                        <input
                            class="review-star-picker__input"
                            type="radio"
                            name="rating"
                            id="{{ $formId }}-rating-{{ $star }}"
                            value="{{ $star }}"
                            @checked($selectedRating === $star)
                            required
                        >
                        <span
                            class="kalles-rating-result__start kalles-rating-result__start--big {{ $star <= $selectedRating ? '' : 'de-active' }}"
                            data-star-value="{{ $star }}"
                            aria-hidden="true"
                        ></span>
                        <span class="visually-hidden">{{ trans_choice('storefront.reviews.stars', $star, ['count' => $star]) }}</span>
                    </label>
                @endfor
            </span>
        </div>
        @error('rating')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </fieldset>

    <div class="mb-3">
        <label class="fw-medium mb-2" for="{{ $formId }}-title">
            {{ __('storefront.reviews.title_label') }}
            <span class="text-muted">({{ __('storefront.auth.optional') }})</span>
        </label>
        <input
            id="{{ $formId }}-title"
            type="text"
            name="title"
            value="{{ old('title', $review?->title) }}"
            maxlength="255"
            class="form-control rounded-pill @error('title') is-invalid @enderror"
        >
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label class="fw-medium mb-2" for="{{ $formId }}-body">{{ __('storefront.reviews.body') }}</label>
        <textarea
            id="{{ $formId }}-body"
            name="body"
            rows="4"
            required
            class="form-control @error('body') is-invalid @enderror"
        >{{ old('body', $review?->body) }}</textarea>
        @error('body')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-teal rounded-pill text-uppercase">
        {{ $submitLabel }}
    </button>
</form>
