@extends('layouts.admin', ['title' => __('admin.orders.title')])

@section('content')
    <x-page-header :title="__('admin.orders.title')" :subtitle="__('admin.orders.index_subtitle')" />

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-3 align-items-end mb-4 p-3 rounded bg-light">
                <div class="col-md-6">
                    <label class="form-label" for="search">{{ __('admin.common.search') }}</label>
                    <input class="au-input" id="search" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.orders.search_placeholder') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">{{ __('admin.common.status') }}</label>
                    <select class="au-input" id="status" name="status">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        @foreach ($statuses as $status)
                            {{-- @selected prints selected when the query string matches this status. --}}
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                {{ __('admin.orders.statuses.'.$status->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" type="submit">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i> {{ __('admin.common.filter') }}
                    </button>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" aria-label="{{ __('admin.common.reset_filters') }}">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-data2">
                    <thead>
                        <tr>
                            <th>{{ __('admin.orders.order_number') }}</th>
                            <th>{{ __('admin.orders.customer') }}</th>
                            <th>{{ __('admin.orders.total') }}</th>
                            <th>{{ __('admin.common.status') }}</th>
                            <th>{{ __('admin.orders.payment_status') }}</th>
                            <th>{{ __('admin.orders.placed_at') }}</th>
                            <th class="text-end">{{ __('admin.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td><code>{{ $order->order_number }}</code></td>
                                <td>
                                    <strong>{{ $order->customerName() }}</strong>
                                    <div class="text-muted small">{{ $order->email }}</div>
                                    @if (! $order->user_id)
                                        <span class="badge bg-secondary">{{ __('admin.orders.guest') }}</span>
                                    @endif
                                </td>
                                <td>{{ number_format((float) $order->total, 2) }}</td>
                                <td>
                                    <span class="{{ $order->status === \App\Enums\OrderStatus::Cancelled ? 'status--denied' : 'status--process' }}">
                                        {{ __('admin.orders.statuses.'.$order->status->value) }}
                                    </span>
                                </td>
                                <td>{{ __('admin.orders.payment_statuses.'.$order->payment_status->value) }}</td>
                                <td>{{ $order->placed_at?->format('M j, Y g:i A') }}</td>
                                <td class="text-end">
                                    <div class="table-data-feature">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm d-inline-flex align-items-center justify-content-center p-0" style="width: 34px; height: 34px;" aria-label="{{ __('admin.common.view_named', ['name' => $order->order_number]) }}">
                                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">{{ __('admin.orders.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- links() renders the paginator and keeps search/status because the query used withQueryString(). --}}
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
