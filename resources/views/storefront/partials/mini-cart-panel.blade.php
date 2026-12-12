{{--
  Shared mini-cart body + footer.
  Used by the offcanvas shell and returned as HTML in AJAX add/remove JSON.
--}}
@php
    // Prefer precomputed items from the controller; fall back to resolving $cart.
    $miniCartItems = $items ?? $cart->content();
    $miniCartSubtotal = $subtotal ?? round($miniCartItems->sum(fn ($item) => $item->lineTotal()), 2);
    $miniCartPlaceholder = asset('kalles/images/products/pr-01.jpg');
@endphp

<div class="offcanvas-body p-0">
    @forelse ($miniCartItems as $item)
        @php
            $product = $item->product();
            $imageSrc = $item->imagePath()
                ? asset('storage/'.$item->imagePath())
                : $miniCartPlaceholder;
        @endphp
        <div class="p-20 {{ ! $loop->first ? 'border-top' : '' }}" data-cart-line data-variant-id="{{ $item->variant->id }}">
            <div class="row">
                <div class="col-5">
                    <a href="{{ route('shop.show', $product->slug) }}">
                        <img src="{{ $imageSrc }}" alt="{{ $product->name }}" class="img-fluid">
                    </a>
                </div>
                <div class="col-7">
                    <h6 class="mb-1">
                        <a href="{{ route('shop.show', $product->slug) }}" class="product-title">{{ $product->name }}</a>
                    </h6>
                    <p class="text-muted fs-12 mb-1">
                        {{ __('storefront.cart.volume', ['volume' => $item->variant->display_name]) }}
                    </p>
                    <p class="fs-14 text-muted d-flex align-items-center gap-2 mb-2">
                        @if ($item->hasSale())
                            <del>${{ number_format((float) $item->variant->compare_at_price, 2) }}</del>
                            <span class="text-danger">${{ number_format($item->unitPrice(), 2) }}</span>
                        @else
                            <span>${{ number_format($item->unitPrice(), 2) }}</span>
                        @endif
                    </p>
                    <p class="fs-13 mb-2">{{ __('storefront.cart.quantity') }}: {{ $item->quantity }}</p>
                    <form action="{{ route('cart.destroy', $item->variant) }}" method="POST" data-mini-cart-remove>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link p-0 main_link" aria-label="{{ __('storefront.cart.remove') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="square-20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                <line x1="14" y1="11" x2="14" y2="17"></line>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="p-20">
            <p class="mb-0 text-muted">{{ __('storefront.cart.empty') }}</p>
        </div>
    @endforelse
</div>
<div class="offcanvas-footer p-20 border-top">
    <div class="d-flex align-items-center mb-3">
        <h5 class="mb-0 flex-grow-1 fs-18">{{ __('storefront.cart.subtotal') }}:</h5>
        <span class="cart_tot_price fs-18">${{ number_format($miniCartSubtotal, 2) }}</span>
    </div>
    <p class="text-muted fs-13 mb-3">{{ __('storefront.cart.taxes_note') }}</p>
    <div class="mt-3 vstack gap-3">
        <a href="{{ route('cart.index') }}" class="btn btn-light w-100 rounded-pill text-uppercase fw-semibold" style="letter-spacing: 4px; font-size: 11px;">
            {{ __('storefront.cart.view_cart') }}
        </a>
        <button type="button" class="btn btn-info w-100 rounded-pill text-uppercase fw-semibold" style="letter-spacing: 4px; font-size: 11px;" disabled>
            {{ __('storefront.cart.checkout_coming_soon') }}
        </button>
    </div>
</div>
