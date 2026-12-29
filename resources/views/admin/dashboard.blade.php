@extends('layouts.admin', [
    'title' => __('admin.dashboard.title'),
])

@section('content')
    {{-- summary is null when the user lacks reports.view. --}}
    @if ($summary === null)
        <x-page-header
            :title="__('admin.dashboard.title')"
            :subtitle="__('admin.dashboard.welcome', ['app' => config('app.name')])"
        />

        <section class="m-card">
            <p class="mb-0">{{ __('admin.dashboard.no_analytics') }}</p>
        </section>
    @else
        <x-page-header
            :title="__('admin.dashboard.title')"
            :subtitle="__('admin.dashboard.analytics_subtitle', ['range' => $period->label()])"
        >
            <x-slot:actions>
                <div class="dropdown">
                    <button type="button" class="date-chip" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('admin.reports.period') }}: {{ __('admin.reports.periods.'.$period->preset) }}">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        {{ __('admin.reports.periods.'.$period->preset) }}
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @foreach (\App\Support\ReportPeriod::PRESETS as $preset)
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center gap-3 {{ $period->preset === $preset ? 'fw-semibold' : '' }}" href="{{ route('admin.dashboard', ['period' => $preset]) }}" @if ($period->preset === $preset) aria-current="true" @endif>
                                    {{ __('admin.reports.periods.'.$preset) }}
                                    @if ($period->preset === $preset)
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{ route('admin.reports.index', $period->query()) }}" class="m-btn m-btn--ghost">
                    <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                    {{ __('admin.nav.reports') }}
                </a>
            </x-slot:actions>
        </x-page-header>

        {{-- Icon, CoolAdmin color, and number format for each KPI card. --}}
        @php
            $cards = [
                'revenue' => ['icon' => 'fa-coins', 'color' => 'c1', 'money' => true],
                'orders' => ['icon' => 'fa-cart-shopping', 'color' => 'c2', 'money' => false],
                'average_order_value' => ['icon' => 'fa-receipt', 'color' => 'c3', 'money' => true],
                'new_customers' => ['icon' => 'fa-user-plus', 'color' => 'c4', 'money' => false],
            ];
        @endphp

        <div class="row row-tight">
            @foreach ($cards as $metric => $card)
                @php($stat = $summary[$metric])
                <div class="col-sm-6 col-lg-3">
                    <article class="stat-card h-100 pb-3" data-metric="{{ $metric }}">
                        <div class="stat-card__head">
                            <p class="stat-card__label">{{ __('admin.dashboard.metrics.'.$metric) }}</p>
                            <span class="stat-card__icon stat-card__icon--{{ $card['color'] }}"><i class="fa-solid {{ $card['icon'] }}" aria-hidden="true"></i></span>
                        </div>
                        <p class="stat-card__value">{{ number_format($stat['value'], $card['money'] ? 2 : 0) }}</p>
                        {{-- change is null when the previous period was zero. --}}
                        @if ($stat['change'] === null)
                            <p class="stat-card__delta mb-0">
                                <span class="stat-card__delta-period ms-0">{{ __('admin.dashboard.no_previous') }}</span>
                            </p>
                        @else
                            <p class="stat-card__delta mb-0 {{ $stat['change'] > 0 ? 'stat-card__delta--up' : ($stat['change'] < 0 ? 'stat-card__delta--down' : '') }}">
                                @if ($stat['change'] != 0)
                                    <i class="fa-solid {{ $stat['change'] > 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}" aria-hidden="true"></i>
                                @endif
                                {{ number_format(abs($stat['change']), 1) }}%
                                <span class="stat-card__delta-period">{{ __('admin.dashboard.vs_previous') }}</span>
                            </p>
                        @endif
                    </article>
                </div>
            @endforeach
        </div>

        {{-- Each id must match a canvas drawn by cooladmin/js/analytics.js. --}}
        <div class="row row-tight mt-3">
            <div class="col-lg-8">
                @include('admin.partials.dashboard-chart', [
                    'id' => 'analytics-sales',
                    'title' => __('admin.dashboard.charts.sales'),
                    'subtitle' => __('admin.dashboard.charts.sales_subtitle'),
                    'hasData' => array_sum($charts['sales']['orders']) > 0,
                ])
            </div>
            <div class="col-lg-4">
                @include('admin.partials.dashboard-chart', [
                    'id' => 'analytics-statuses',
                    'title' => __('admin.dashboard.charts.statuses'),
                    'subtitle' => __('admin.dashboard.charts.statuses_subtitle'),
                    'hasData' => array_sum($charts['statuses']['values']) > 0,
                ])
            </div>
        </div>

        <div class="row row-tight mt-3">
            <div class="col-lg-6">
                @include('admin.partials.dashboard-chart', [
                    'id' => 'analytics-products',
                    'title' => __('admin.dashboard.charts.products'),
                    'subtitle' => __('admin.dashboard.charts.products_subtitle'),
                    'hasData' => $charts['products']['values'] !== [],
                ])
            </div>
            <div class="col-lg-6">
                @include('admin.partials.dashboard-chart', [
                    'id' => 'analytics-categories',
                    'title' => __('admin.dashboard.charts.categories'),
                    'subtitle' => __('admin.reports.gross_sales_note'),
                    'hasData' => $charts['categories']['values'] !== [],
                ])
            </div>
        </div>

        @if ($recentOrders !== null || $lowStock !== null)
            {{-- A single visible list takes the full width. --}}
            @php($listColumn = $recentOrders !== null && $lowStock !== null ? 'col-lg-6' : 'col-12')
            <div class="row row-tight mt-3">
                @if ($recentOrders !== null)
                    <div class="{{ $listColumn }}">
                        <section class="m-card h-100" aria-labelledby="recent-orders-title">
                            <header class="m-card__header">
                                <h2 class="m-card__title" id="recent-orders-title">{{ __('admin.dashboard.recent_orders') }}</h2>
                                <a href="{{ route('admin.orders.index') }}" class="m-btn m-btn--ghost">{{ __('admin.dashboard.view_all') }}</a>
                            </header>
                            <div class="table-responsive">
                                <table class="m-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">{{ __('admin.orders.order_number') }}</th>
                                            <th scope="col">{{ __('admin.orders.customer') }}</th>
                                            <th scope="col" class="text-end">{{ __('admin.orders.total') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentOrders as $order)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('admin.orders.show', $order['order_number']) }}">{{ $order['order_number'] }}</a>
                                                    <div class="text-muted small">{{ $order['placed_at'] }}</div>
                                                </td>
                                                <td>
                                                    {{ $order['customer'] }}
                                                    <div class="text-muted small">{{ __('admin.orders.statuses.'.$order['status']) }}</div>
                                                </td>
                                                <td class="num">{{ number_format($order['total'], 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-center">{{ __('admin.orders.empty') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                @endif

                @if ($lowStock !== null)
                    <div class="{{ $listColumn }}">
                        <section class="m-card h-100" aria-labelledby="low-stock-title">
                            <header class="m-card__header">
                                <h2 class="m-card__title" id="low-stock-title">{{ __('admin.dashboard.low_stock') }}</h2>
                                <a href="{{ route('admin.inventory.index') }}" class="m-btn m-btn--ghost">{{ __('admin.dashboard.view_all') }}</a>
                            </header>
                            <div class="table-responsive">
                                <table class="m-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">{{ __('admin.common.product') }}</th>
                                            <th scope="col" class="text-end">{{ __('admin.inventory.available') }}</th>
                                            <th scope="col" class="text-end">{{ __('admin.dashboard.threshold') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($lowStock as $stock)
                                            <tr>
                                                <td>
                                                    {{ $stock['product'] }}
                                                    <div class="text-muted small">{{ $stock['variant'] }}</div>
                                                </td>
                                                <td class="num text-danger">{{ $stock['available'] }}</td>
                                                <td class="num">{{ $stock['threshold'] }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-center">{{ __('admin.dashboard.no_low_stock') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                @endif
            </div>
        @endif

        @push('styles')
            <style>
                body.app .m-table th + th,
                body.app .m-table td + td { padding-inline-start: 12px; }
                body.app .m-table td.text-danger { color: var(--m-danger); }
            </style>
        @endpush

        {{-- Chart.js is loaded only on this page. --}}
        @push('vendor-scripts')
            <script src="{{ asset('cooladmin/vendor/chartjs/chart.umd.js-4.5.1.min.js') }}"></script>
        @endpush

        {{-- @json safely escapes values such as product names. --}}
        @push('scripts')
            <script>
                window.analyticsCharts = @json($charts);
            </script>
            <script src="{{ asset('cooladmin/js/analytics.js') }}"></script>
        @endpush
    @endif
@endsection
