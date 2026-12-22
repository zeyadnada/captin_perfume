@extends('layouts.storefront')

@section('content')
    <div
        style="background-image: url('{{ asset('kalles/images/shopping-cart/shopping-cart-head.jpg') }}'); background-size: cover; background-position: center;"
        class="position-relative"
    >
        <div class="position-absolute top-0 start-0 right-0 bottom-0 bg-dark w-100 opacity-50"></div>
        <div class="container">
            <div class="text-white text-center py-5 position-relative">
                <h4 class="fs-20 fw-medium text-uppercase mb-0">{{ __('storefront.checkout.success_title') }}</h4>
            </div>
        </div>
    </div>

    <section>
        <div class="container">
            <div class="row justify-content-center my-5">
                <div class="col-lg-8">
                    <h3 class="border-bottom pb-3 mb-0">{{ __('storefront.checkout.success_heading') }}</h3>
                    <div class="filter-title mb-4 bg-teal" style="width: 134px;"></div>

                    <div class="checkout-order mb-4">
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.success_order_number') }}</h6>
                            <p class="mb-0 lh-lg">{{ $order->order_number }}</p>
                        </div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.orders.status') }}</h6>
                            <p class="mb-0 lh-lg">{{ __('storefront.orders.statuses.'.$order->status->value) }}</p>
                        </div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.success_payment') }}</h6>
                            <p class="mb-0 lh-lg">{{ __('storefront.checkout.cash_on_delivery') }} ({{ __('storefront.orders.payment_statuses.'.$order->payment_status->value) }})</p>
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

                    <a href="{{ route('shop.index') }}" class="btn btn-teal rounded-pill text-uppercase px-4">
                        {{ __('storefront.checkout.success_continue') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
