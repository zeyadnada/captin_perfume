@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.show') }}">{{ __('storefront.account.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.orders.breadcrumb') }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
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
                <div class="border rounded-3 bg-white overflow-hidden">
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('storefront.orders.order_number') }}</th>
                                    <th>{{ __('storefront.orders.placed_at') }}</th>
                                    <th>{{ __('storefront.orders.status') }}</th>
                                    <th>{{ __('storefront.orders.payment_status') }}</th>
                                    <th>{{ __('storefront.orders.total') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td><code>{{ $order->order_number }}</code></td>
                                        <td>{{ $order->placed_at?->format('M j, Y') }}</td>
                                        <td>{{ __('storefront.orders.statuses.'.$order->status->value) }}</td>
                                        <td>{{ __('storefront.orders.payment_statuses.'.$order->payment_status->value) }}</td>
                                        <td>${{ number_format((float) $order->total, 2) }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('account.orders.show', $order) }}" class="btn btn-dark btn-sm rounded-pill text-uppercase">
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

            <div class="mt-4">
                <a href="{{ route('account.show') }}" class="text-teal">{{ __('storefront.orders.back_to_account') }}</a>
            </div>
        </div>
    </section>
@endsection
