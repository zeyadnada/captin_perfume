@extends('layouts.storefront')

@php
    $placeholderImage = asset('kalles/images/products/pr-01.jpg');
@endphp

@section('content')
    <div
        style="background-image: url('{{ asset('kalles/images/shopping-cart/shopping-cart-head.jpg') }}'); background-size: cover; background-position: center;"
        class="position-relative"
    >
        <div class="position-absolute top-0 start-0 right-0 bottom-0 bg-dark w-100 opacity-50"></div>
        <div class="container">
            <div class="text-white text-center py-5 position-relative">
                <h4 class="fs-20 fw-medium text-uppercase mb-0">{{ __('storefront.cart.title') }}</h4>
            </div>
        </div>
    </div>

    <section>
        <div class="container">
            <div class="mt-md-5 pt-4 pb-5">
                @if ($items->isEmpty())
                    <div class="text-center py-5">
                        <p class="fs-18 mb-4">{{ __('storefront.cart.empty') }}</p>
                        <a href="{{ route('shop.index') }}" class="btn btn-teal rounded-pill text-uppercase px-4">
                            {{ __('storefront.cart.continue_shopping') }}
                        </a>
                    </div>
                @else
                    <div class="row d-none d-lg-flex border-bottom">
                        <div class="col-6">
                            <h6 class="text-uppercase">{{ __('storefront.cart.product') }}</h6>
                        </div>
                        <div class="col-2">
                            <h6 class="text-uppercase">{{ __('storefront.cart.price') }}</h6>
                        </div>
                        <div class="col-2">
                            <h6 class="text-uppercase text-center">{{ __('storefront.cart.quantity') }}</h6>
                        </div>
                        <div class="col-2">
                            <h6 class="text-uppercase text-end">{{ __('storefront.cart.total') }}</h6>
                        </div>
                    </div>

                    @foreach ($items as $item)
                        @php
                            $product = $item->product();
                            $imageSrc = $item->imagePath()
                                ? asset('storage/'.$item->imagePath())
                                : $placeholderImage;
                            $unitPrice = number_format($item->unitPrice(), 2);
                            $lineTotal = number_format($item->lineTotal(), 2);
                        @endphp
                        <div class="row g-0 border-bottom align-items-center py-3">
                            <div class="col-md-6">
                                <div class="d-flex gap-3 align-items-start align-items-md-center">
                                    <a href="{{ route('shop.show', $product->slug) }}">
                                        <img src="{{ $imageSrc }}" alt="{{ $product->name }}" width="90" height="90" class="object-fit-contain">
                                    </a>
                                    <div class="w-100">
                                        <div class="px-2 pb-2">
                                            <h6 class="fs-16 mb-1">
                                                <a href="{{ route('shop.show', $product->slug) }}" class="text-reset text-decoration-none">
                                                    {{ $product->name }}
                                                </a>
                                            </h6>
                                            <p class="text-muted fs-13 mb-2">
                                                {{ __('storefront.cart.volume', ['volume' => $item->variant->display_name]) }}
                                            </p>
                                            <form action="{{ route('cart.destroy', $item->variant) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link p-0 text-muted" aria-label="{{ __('storefront.cart.remove') }}">
                                                    <svg width="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>

                                        <div class="border-bottom border-top border-dotted p-2 d-md-none">
                                            <p class="text-muted m-0">${{ $unitPrice }}</p>
                                        </div>

                                        <form
                                            action="{{ route('cart.update', $item->variant) }}"
                                            method="POST"
                                            class="m-2 d-md-none d-flex align-items-center gap-2"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <div class="input-step border border-dark rounded-pill">
                                                <button type="button" class="minus material-shadow text-dark fw-bold" aria-label="{{ __('storefront.product.decrease_quantity') }}">–</button>
                                                <input
                                                    type="number"
                                                    name="quantity"
                                                    class="product-quantity fw-bold fs-6"
                                                    value="{{ $item->quantity }}"
                                                    min="1"
                                                    max="{{ $item->maxQuantity }}"
                                                    aria-label="{{ __('storefront.cart.quantity') }}"
                                                >
                                                <button type="button" class="plus material-shadow text-dark fw-bold" aria-label="{{ __('storefront.product.increase_quantity') }}">+</button>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill">
                                                {{ __('storefront.cart.update') }}
                                            </button>
                                        </form>

                                        <div class="border-top border-dotted p-2 d-md-none">
                                            <p class="m-0">${{ $lineTotal }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 justify-content-between d-none d-md-flex align-items-center">
                                <p class="text-muted mb-0">${{ $unitPrice }}</p>
                                <form
                                    action="{{ route('cart.update', $item->variant) }}"
                                    method="POST"
                                    class="d-flex align-items-center gap-2"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <div class="input-step border border-dark rounded-pill">
                                        <button type="button" class="minus material-shadow text-dark fw-bold" aria-label="{{ __('storefront.product.decrease_quantity') }}">–</button>
                                        <input
                                            type="number"
                                            name="quantity"
                                            class="product-quantity fw-bold fs-6"
                                            value="{{ $item->quantity }}"
                                            min="1"
                                            max="{{ $item->maxQuantity }}"
                                            aria-label="{{ __('storefront.cart.quantity') }}"
                                        >
                                        <button type="button" class="plus material-shadow text-dark fw-bold" aria-label="{{ __('storefront.product.increase_quantity') }}">+</button>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill">
                                        {{ __('storefront.cart.update') }}
                                    </button>
                                </form>
                                <p class="text-black text-end mb-0">${{ $lineTotal }}</p>
                            </div>
                        </div>
                    @endforeach

                    <div class="row py-5 form-comman">
                        <div class="col-md-6">
                            <a href="{{ route('shop.index') }}" class="btn btn-light rounded-pill text-uppercase">
                                {{ __('storefront.cart.continue_shopping') }}
                            </a>
                        </div>
                        <div class="col-md-6 text-md-end mt-4 mt-md-0">
                            <h5 class="text-uppercase">{{ __('storefront.cart.subtotal') }} : ${{ number_format($subtotal, 2) }}</h5>
                            <p class="text-muted mb-3">{{ __('storefront.cart.taxes_note') }}</p>
                            <button type="button" class="btn btn-teal px-5 py-2 rounded-pill mb-3 text-uppercase" disabled>
                                {{ __('storefront.cart.checkout_coming_soon') }}
                            </button>
                            <div>
                                <img src="{{ asset('kalles/images/shopping-cart/cart_image.png') }}" style="width: 300px;" alt="">
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
