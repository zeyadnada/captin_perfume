@extends('layouts.storefront-account')

@section('account-breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.orders.breadcrumb') }}</li>
@endsection

@section('account-content')
    <div class="mb-4">
        <h3 class="mb-1">{{ __('storefront.orders.title') }}</h3>
        <p class="text-muted mb-0">{{ __('storefront.orders.subtitle') }}</p>
    </div>

    @if ($orders->isEmpty())
        <div class="border rounded-3 p-4 p-md-5 bg-white text-center">
            <p class="mb-3">{{ __('storefront.orders.empty') }}</p>
            <a href="{{ route('shop.index') }}" class="btn btn-teal rounded-pill text-uppercase">
                {{ __('storefront.orders.shop_now') }}
            </a>
        </div>
    @else
        <div class="storefront-account-table-wrap border rounded-3 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle storefront-account-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('storefront.orders.order_number') }}</th>
                            <th scope="col">{{ __('storefront.orders.placed_at') }}</th>
                            <th scope="col">{{ __('storefront.orders.status') }}</th>
                            <th scope="col">{{ __('storefront.orders.payment_status') }}</th>
                            <th scope="col">{{ __('storefront.orders.total') }}</th>
                            <th scope="col" class="text-end">
                                <span class="visually-hidden">{{ __('storefront.orders.view') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="storefront-account-table__order">{{ $order->order_number }}</td>
                                <td>{{ $order->placed_at?->format('M j, Y') }}</td>
                                <td>{{ __('storefront.orders.statuses.'.$order->status->value) }}</td>
                                <td>{{ __('storefront.orders.payment_statuses.'.$order->payment_status->value) }}</td>
                                <td>${{ number_format((float) $order->total, 2) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-teal btn-sm rounded-pill text-uppercase px-3">
                                        {{ __('storefront.orders.view') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
