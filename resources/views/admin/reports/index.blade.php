@extends('layouts.admin', ['title' => __('admin.reports.title')])

{{-- Keep the current filters for export, and restore input after a validation error. --}}
@php
    $filters = ['report' => $type->value, ...$period->query()];
    $selectedPeriod = old('period', $period->preset);
    $from = old('from', $period->start->toDateString());
    $to = old('to', $period->end->toDateString());
@endphp

@section('content')
    <x-page-header :title="__('admin.reports.title')" :subtitle="__('admin.reports.index_subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.reports.export', $filters) }}" class="au-btn au-btn--green au-btn--small">
                <i class="fa-solid fa-download" aria-hidden="true"></i> {{ __('admin.reports.export') }}
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            {{-- Switching reports keeps the selected period. --}}
            <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="{{ __('admin.reports.report') }}">
                @foreach ($types as $option)
                    <a href="{{ route('admin.reports.index', ['report' => $option->value, ...$period->query()]) }}"
                       class="btn btn-sm {{ $option === $type ? 'btn-primary' : 'btn-outline-secondary' }}"
                       @if ($option === $type) aria-current="page" @endif>
                        {{ __('admin.reports.types.'.$option->value) }}
                    </a>
                @endforeach
            </nav>

            {{-- Inventory is a current snapshot and has no date filter. --}}
            @if ($type->usesPeriod())
                <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end mt-3 p-3 rounded bg-light">
                    <input type="hidden" name="report" value="{{ $type->value }}">
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="period">{{ __('admin.reports.period') }}</label>
                        <select class="au-input" id="period" name="period">
                            @foreach ([...\App\Support\ReportPeriod::PRESETS, \App\Support\ReportPeriod::CUSTOM] as $preset)
                                <option value="{{ $preset }}" @selected($selectedPeriod === $preset)>{{ __('admin.reports.periods.'.$preset) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-3" data-custom-range @if ($selectedPeriod !== 'custom') hidden @endif>
                        <label class="form-label" for="from">{{ __('admin.reports.from') }}</label>
                        <input class="au-input @error('from') is-invalid @enderror" type="date" id="from" name="from" value="{{ is_string($from) ? $from : '' }}">
                    </div>
                    <div class="col-md-6 col-xl-3" data-custom-range @if ($selectedPeriod !== 'custom') hidden @endif>
                        <label class="form-label" for="to">{{ __('admin.reports.to') }}</label>
                        <input class="au-input @error('to') is-invalid @enderror" type="date" id="to" name="to" value="{{ is_string($to) ? $to : '' }}">
                    </div>
                    <div class="col-md-6 col-xl-3 d-flex align-items-end gap-2">
                        <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" type="submit">
                            <i class="fa-solid fa-filter" aria-hidden="true"></i> {{ __('admin.common.filter') }}
                        </button>
                        <a href="{{ route('admin.reports.index', ['report' => $type->value]) }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" aria-label="{{ __('admin.common.reset_filters') }}">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        </a>
                    </div>
                </form>
                <p class="text-muted small mt-3 mb-0">
                    <strong>{{ $period->label() }}</strong> · {{ __('admin.reports.notes.'.$type->value) }}
                </p>
            @else
                <p class="text-muted small mb-0">{{ __('admin.reports.notes.'.$type->value) }}</p>
            @endif
        </div>
    </div>

    {{-- One generic table renders every report from its column definitions. --}}
    @foreach ($sections as $section)
        <div class="au-card report-card m-b-30">
            <div class="au-card-inner">
                <h2 class="h5 mb-3">{{ $section['title'] }}</h2>
                <div class="table-responsive report-table-wrap">
                    <table class="table table-data2 report-table">
                        <thead>
                            <tr>
                                @foreach ($section['columns'] as $column => $format)
                                    <th scope="col" @class(['text-end' => $format !== 'text', 'report-revenue' => in_array($column, ['revenue', 'sales'], true)])>{{ __('admin.reports.columns.'.$column) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($section['rows'] as $row)
                                <tr>
                                    @foreach ($section['columns'] as $column => $format)
                                        <td @class(['text-end' => $format !== 'text', 'report-revenue' => in_array($column, ['revenue', 'sales'], true)])>
                                            @if ($format === 'money')
                                                {{ number_format($row[$column], 2) }}
                                            @elseif ($format === 'int')
                                                {{ number_format($row[$column]) }}
                                            @elseif ($column === 'status')
                                                <span class="{{ $row['low'] ? 'status--denied' : 'status--process' }}">{{ $row[$column] }}</span>
                                            @else
                                                {{ $row[$column] }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($section['columns']) }}" class="text-center py-4">{{ __('admin.reports.empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                        {{-- Totals cover all pages of the filtered report. --}}
                        @if ($section['totals'] !== null)
                            <tfoot>
                                <tr>
                                    @foreach ($section['columns'] as $column => $format)
                                        @php($total = $section['totals'][$column] ?? null)
                                        <td @class(['text-end' => $format !== 'text', 'report-revenue' => in_array($column, ['revenue', 'sales'], true)])>
                                            @if ($total !== null)
                                                {{ match ($format) {
                                                    'money' => number_format($total, 2),
                                                    'int' => number_format($total),
                                                    default => $total,
                                                } }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                @if ($section['rows']->hasPages())
                    <div class="mt-3">{{ $section['rows']->links() }}</div>
                @endif
            </div>
        </div>
    @endforeach

    @push('styles')
        <style>
            /* clip keeps the layout's clipping without creating a scroll container that would disable sticky. */
            body.app .page-wrapper,
            body.app .report-card { overflow: clip; }
            body.app .report-table-wrap { overflow: visible; }
            /* Wide tables scroll inside their own box instead. */
            body.app .report-table-wrap.is-scrollable { overflow: auto; max-height: 70vh; }
            body.app .report-table.table { border-collapse: separate; border-spacing: 0; }
            /* Pin the header below the admin top bar. The background hides rows passing underneath. */
            body.app .report-table.table thead th {
                position: sticky;
                top: var(--report-header-offset, 0px);
                z-index: 2;
                background: var(--m-surface);
            }
            body.app .report-table-wrap.is-scrollable .report-table.table thead th { top: 0; }
            body.app .report-table.table tfoot td {
                padding: 12px;
                font-size: 13.5px;
                font-weight: 600;
                color: var(--m-text);
                background: var(--m-surface-2);
                border-top: 2px solid var(--m-border);
                border-bottom: 0;
            }
            /* Highlight the Revenue and Sales columns. */
            body.app .report-table.table thead th.report-revenue,
            body.app .report-table.table tbody tr td.report-revenue,
            body.app .report-table.table tbody tr:hover td.report-revenue {
                color: #047857;
                background: var(--m-success-soft);
            }
            body.app .report-table.table tbody td.report-revenue { font-weight: 500; }
            body.app .report-table.table tfoot td.report-revenue {
                color: #065f46;
                background: #d1fae5;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            (function () {
                const wraps = document.querySelectorAll('.report-table-wrap');

                const layout = () => {
                    // Find where the fixed top bar ends.
                    let offset = 0;
                    document.querySelectorAll('.header-desktop, .header-mobile').forEach((header) => {
                        const style = getComputedStyle(header);
                        if (style.display !== 'none' && (style.position === 'fixed' || style.position === 'sticky')) {
                            offset = Math.max(offset, header.getBoundingClientRect().bottom);
                        }
                    });
                    document.body.style.setProperty('--report-header-offset', offset + 'px');

                    wraps.forEach((wrap) => {
                        // Measure the table at its natural width before choosing a mode.
                        wrap.classList.remove('is-scrollable');
                        const table = wrap.querySelector('table');
                        wrap.classList.toggle('is-scrollable', table.scrollWidth > wrap.clientWidth + 1);
                    });
                };

                layout();
                window.addEventListener('resize', layout);
                document.fonts?.ready.then(layout);
            })();

            (function () {
                const period = document.getElementById('period');
                if (!period) return;

                // Show and require the date inputs only for a custom range.
                const sync = () => {
                    document.querySelectorAll('[data-custom-range]').forEach((field) => {
                        field.hidden = period.value !== 'custom';
                        field.querySelector('input').required = !field.hidden;
                    });
                };

                period.addEventListener('change', sync);
                sync();
            })();
        </script>
    @endpush
@endsection
