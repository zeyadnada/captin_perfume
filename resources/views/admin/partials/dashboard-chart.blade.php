{{-- Chart card. Expects $id, $title, $subtitle, and $hasData. --}}
<section class="m-card h-100" aria-labelledby="{{ $id }}-title">
    <header class="m-card__header">
        <div>
            <h2 class="m-card__title" id="{{ $id }}-title">{{ $title }}</h2>
            <p class="m-card__subtitle">{{ $subtitle }}</p>
        </div>
    </header>
    {{-- Chart.js needs a container with a fixed height to size the canvas. --}}
    <div style="height: 280px; position: relative;">
        @if ($hasData)
            <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}"></canvas>
        @else
            <div class="h-100 d-flex flex-column align-items-center justify-content-center text-muted text-center">
                <i class="fa-solid fa-chart-simple fa-2x mb-2" aria-hidden="true"></i>
                <p class="mb-0">{{ __('admin.dashboard.no_data') }}</p>
            </div>
        @endif
    </div>
</section>
