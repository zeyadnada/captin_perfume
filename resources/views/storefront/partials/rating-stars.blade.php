@php
    $ratingValue = (float) ($rating ?? 0);
    $roundedRating = (int) round($ratingValue);
    $starClass = $starClass ?? 'kalles-rating-result__start--big';
@endphp
<div class="kalles-rating-result {{ $wrapperClass ?? '' }}">
    <span class="kalles-rating-result__pipe">
        @for ($star = 1; $star <= 5; $star++)
            <span class="kalles-rating-result__start {{ $starClass }} {{ $star <= $roundedRating ? '' : 'de-active' }}"></span>
        @endfor
    </span>
    @isset($countLabel)
        <span class="kalles-rating-result__number">{{ $countLabel }}</span>
    @endisset
</div>
