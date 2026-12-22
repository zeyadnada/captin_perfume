@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.show') }}">{{ __('storefront.account.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.orders.index') }}">{{ __('storefront.orders.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h3 class="mb-1">{{ __('storefront.orders.show_title', ['number' => $order->order_number]) }}</h3>
                    <p class="text-muted mb-4">{{ __('storefront.orders.show_subtitle') }}</p>

                    <div class="checkout-order mb-4">
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.orders.status') }}</h6>
                            {{-- The page reads the snapshot saved at checkout, not the live catalog. --}}
                            <p class="mb-0 lh-lg">{{ __('storefront.orders.statuses.'.$order->status->value) }}</p>
                        </div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.orders.payment_status') }}</h6>
                            <p class="mb-0 lh-lg">{{ __('storefront.orders.payment_statuses.'.$order->payment_status->value) }}</p>
                        </div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.success_payment') }}</h6>
                            <p class="mb-0 lh-lg">{{ __('storefront.checkout.cash_on_delivery') }}</p>
                        </div>
                        @foreach ($order->items as $item)
                            <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                                <h6 class="mb-0 lh-lg">
                                    <span class="fw-normal">{{ $item->product_name }}</span>
                                    × {{ $item->quantity }}
                                    <span class="d-block fs-13 text-muted fw-normal">
                                        {{ __('storefront.cart.volume', ['volume' => $item->variant_label]) }}
                                    </span>
                                </h6>
                                <p class="mb-0 lh-lg">${{ number_format((float) $item->line_total, 2) }}</p>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.subtotal') }}</h6>
                            <p class="mb-0 lh-lg">${{ number_format((float) $order->subtotal, 2) }}</p>
                        </div>
                        @if ((float) $order->discount_amount > 0)
                            <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                                <h6 class="mb-0 lh-lg">
                                    {{ __('storefront.checkout.discount') }}
                                    @if ($order->coupon_code)
                                        <span class="d-block fs-13 text-muted fw-normal">{{ $order->coupon_code }}</span>
                                    @endif
                                </h6>
                                <p class="mb-0 lh-lg">-${{ number_format((float) $order->discount_amount, 2) }}</p>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.shipping') }}</h6>
                            <p class="mb-0 lh-lg">{{ __('storefront.checkout.shipping_free') }}</p>
                        </div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.total') }}</h6>
                            <p class="mb-0 lh-lg">${{ number_format((float) $order->total, 2) }}</p>
                        </div>
                    </div>

                    <h5 class="mb-3">{{ __('storefront.checkout.success_delivery') }}</h5>
                    <p class="mb-1">{{ $order->customerName() }}</p>
                    <p class="mb-1">{{ $order->address_line1 }}</p>
                    @if ($order->address_line2)
                        <p class="mb-1">{{ $order->address_line2 }}</p>
                    @endif
                    <p class="mb-1">{{ $order->city }}, {{ $order->state }} {{ $order->postal_code }}</p>
                    <p class="mb-1">{{ $order->country }}</p>
                    <p class="mb-1">{{ $order->phone }}</p>
                    <p class="mb-4">{{ $order->email }}</p>

                    @if ($order->notes)
                        <h5 class="mb-3">{{ __('storefront.checkout.notes') }}</h5>
                        <p class="mb-4">{{ $order->notes }}</p>
                    @endif

                    <a href="{{ route('account.orders.index') }}" class="btn btn-teal rounded-pill text-uppercase px-4">
                        {{ __('storefront.orders.back_to_orders') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
