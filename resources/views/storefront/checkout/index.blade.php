@extends('layouts.storefront')

@section('content')
    <div
        style="background-image: url('{{ asset('kalles/images/shopping-cart/shopping-cart-head.jpg') }}'); background-size: cover; background-position: center;"
        class="position-relative"
    >
        <div class="position-absolute top-0 start-0 right-0 bottom-0 bg-dark w-100 opacity-50"></div>
        <div class="container">
            <div class="text-white text-center py-5 position-relative">
                <h4 class="fs-20 fw-medium text-uppercase mb-0">{{ __('storefront.checkout.title') }}</h4>
            </div>
        </div>
    </div>

    <section>
        <div class="container">
            <div class="row my-5">
                <div class="col-md-6 col-lg-7">
                    <h3 class="border-bottom pb-3 mb-0">{{ __('storefront.checkout.billing_details') }}</h3>
                    <div class="filter-title mb-4 bg-teal" style="width: 134px;"></div>

                    @guest
                        <p class="mb-4">
                            {{ __('storefront.checkout.login_hint') }}
                            <a href="{{ route('login') }}" class="text-teal">{{ __('storefront.checkout.login_link') }}</a>
                        </p>
                    @endguest

                    @auth
                        @if ($addresses->isNotEmpty())
                            <div class="mb-4" id="saved-address-picker">
                                <p class="fw-medium mb-2">{{ __('storefront.checkout.saved_addresses') }}</p>
                                @foreach ($addresses as $address)
                                    <div class="form-check mb-2">
                                        <input
                                            class="form-check-input saved-address-option"
                                            type="radio"
                                            name="saved_address_choice"
                                            id="saved_address_{{ $address->id }}"
                                            value="{{ $address->id }}"
                                            data-address='@json($address->toCheckoutPrefill())'
                                            @checked(! old() && $address->is_default)
                                        >
                                        <label class="form-check-label" for="saved_address_{{ $address->id }}">
                                            {{ $address->label ?: $address->recipientName() }}
                                            — {{ $address->address_line1 }}, {{ $address->city }}
                                            @if ($address->is_default)
                                                <span class="badge bg-teal">{{ __('storefront.addresses.default_badge') }}</span>
                                            @endif
                                        </label>
                                    </div>
                                @endforeach
                                <div class="form-check mb-2">
                                    <input
                                        class="form-check-input saved-address-option"
                                        type="radio"
                                        name="saved_address_choice"
                                        id="saved_address_new"
                                        value="new"
                                        @checked(old() || ! $addresses->contains(fn ($address) => $address->is_default))
                                    >
                                    <label class="form-check-label" for="saved_address_new">
                                        {{ __('storefront.checkout.use_new_address') }}
                                    </label>
                                </div>
                            </div>
                        @endif
                    @endauth

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('checkout.store') }}" method="POST" class="form-comman" id="checkout-form">
                        @csrf
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label class="fw-medium mb-2" for="first_name">{{ __('storefront.checkout.first_name') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('first_name') is-invalid @enderror"
                                    id="first_name"
                                    name="first_name"
                                    type="text"
                                    value="{{ old('first_name', $prefill['first_name'] ?? '') }}"
                                    autocomplete="given-name"
                                    required
                                >
                            </div>
                            <div class="col-lg-6">
                                <label class="fw-medium mb-2" for="last_name">{{ __('storefront.checkout.last_name') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('last_name') is-invalid @enderror"
                                    id="last_name"
                                    name="last_name"
                                    type="text"
                                    value="{{ old('last_name', $prefill['last_name'] ?? '') }}"
                                    autocomplete="family-name"
                                    required
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="country">{{ __('storefront.checkout.country') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('country') is-invalid @enderror"
                                    id="country"
                                    name="country"
                                    type="text"
                                    value="{{ old('country', $prefill['country'] ?? '') }}"
                                    autocomplete="country-name"
                                    required
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="address_line1">{{ __('storefront.checkout.address_line1') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('address_line1') is-invalid @enderror"
                                    id="address_line1"
                                    name="address_line1"
                                    type="text"
                                    value="{{ old('address_line1', $prefill['address_line1'] ?? '') }}"
                                    placeholder="{{ __('storefront.checkout.address_line1_placeholder') }}"
                                    autocomplete="address-line1"
                                    required
                                >
                                <input
                                    class="form-control rounded-pill mt-3 @error('address_line2') is-invalid @enderror"
                                    id="address_line2"
                                    name="address_line2"
                                    type="text"
                                    value="{{ old('address_line2', $prefill['address_line2'] ?? '') }}"
                                    placeholder="{{ __('storefront.checkout.address_line2') }} ({{ __('storefront.checkout.optional') }})"
                                    autocomplete="address-line2"
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="city">{{ __('storefront.checkout.city') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('city') is-invalid @enderror"
                                    id="city"
                                    name="city"
                                    type="text"
                                    value="{{ old('city', $prefill['city'] ?? '') }}"
                                    autocomplete="address-level2"
                                    required
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="state">{{ __('storefront.checkout.state') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('state') is-invalid @enderror"
                                    id="state"
                                    name="state"
                                    type="text"
                                    value="{{ old('state', $prefill['state'] ?? '') }}"
                                    autocomplete="address-level1"
                                    required
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="postal_code">{{ __('storefront.checkout.postal_code') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('postal_code') is-invalid @enderror"
                                    id="postal_code"
                                    name="postal_code"
                                    type="text"
                                    value="{{ old('postal_code', $prefill['postal_code'] ?? '') }}"
                                    autocomplete="postal-code"
                                    required
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="phone">{{ __('storefront.checkout.phone') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('phone') is-invalid @enderror"
                                    id="phone"
                                    name="phone"
                                    type="text"
                                    value="{{ old('phone', $prefill['phone'] ?? '') }}"
                                    autocomplete="tel"
                                    required
                                >
                            </div>
                            <div class="col-12 mt-4">
                                <label class="fw-medium mb-2" for="email">{{ __('storefront.checkout.email') }} *</label>
                                <input
                                    class="form-control rounded-pill @error('email') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email', $prefill['email'] ?? '') }}"
                                    autocomplete="email"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mt-5 pt-md-3">
                            <h3 class="border-bottom pb-3 mb-0">{{ __('storefront.checkout.shipping_details') }}</h3>
                            <div class="filter-title mb-4 bg-teal" style="width: 134px;"></div>
                            <div class="col-12">
                                <label class="fw-medium mb-2" for="notes">
                                    {{ __('storefront.checkout.notes') }}
                                    ({{ __('storefront.checkout.optional') }})
                                </label>
                                <textarea
                                    class="form-control @error('notes') is-invalid @enderror"
                                    style="border-radius: 20px;"
                                    id="notes"
                                    name="notes"
                                    placeholder="{{ __('storefront.checkout.notes_placeholder') }}"
                                    rows="6"
                                >{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-md-6 col-lg-5 mt-5 mt-md-0">
                    <div class="checkout-order">
                        <h3 class="border-bottom pb-3 mb-0 fs-22">{{ __('storefront.checkout.your_order') }}</h3>
                        <div class="filter-title mb-4 bg-teal" style="width: 134px;"></div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.product') }}</h6>
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.subtotal') }}</h6>
                        </div>
                        @foreach ($items as $item)
                            <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                                <h6 class="mb-0 lh-lg">
                                    <span class="fw-normal">{{ $item->product()->name }}</span>
                                    × {{ $item->quantity }}
                                    <span class="d-block fs-13 text-muted fw-normal">
                                        {{ __('storefront.cart.volume', ['volume' => $item->variant->display_name]) }}
                                    </span>
                                </h6>
                                <p class="mb-0 lh-lg">${{ number_format($item->lineTotal(), 2) }}</p>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.subtotal') }}</h6>
                            <p class="mb-0 lh-lg">${{ number_format($subtotal, 2) }}</p>
                        </div>
                        @if ($appliedCoupon)
                            <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                                <h6 class="mb-0 lh-lg">
                                    {{ __('storefront.checkout.discount') }}
                                    <span class="d-block fs-13 text-muted fw-normal">{{ $appliedCoupon->code }}</span>
                                </h6>
                                <p class="mb-0 lh-lg">-${{ number_format($discount, 2) }}</p>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.shipping') }}</h6>
                            <p class="mb-0 lh-lg">{{ __('storefront.checkout.shipping_free') }}</p>
                        </div>
                        <div class="d-flex justify-content-between fw-medium border-bottom mb-0 p-2">
                            <h6 class="mb-0 lh-lg">{{ __('storefront.checkout.total') }}</h6>
                            <p class="mb-0 lh-lg">${{ number_format($total, 2) }}</p>
                        </div>

                        <div class="py-3 border-bottom">
                            @if ($couponError)
                                <div class="alert alert-danger py-2" role="alert">{{ $couponError }}</div>
                            @endif
                            @error('code')
                                <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
                            @enderror

                            @if ($appliedCoupon)
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <p class="mb-0">
                                        {{ __('storefront.checkout.coupon') }}:
                                        <strong>{{ $appliedCoupon->code }}</strong>
                                    </p>
                                    <form method="POST" action="{{ route('checkout.coupon.destroy') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill">
                                            {{ __('storefront.checkout.coupon_remove') }}
                                        </button>
                                    </form>
                                </div>
                            @else
                                <form method="POST" action="{{ route('checkout.coupon.store') }}" class="d-flex gap-2">
                                    @csrf
                                    <label class="visually-hidden" for="coupon_code">{{ __('storefront.checkout.coupon_code') }}</label>
                                    <input
                                        class="form-control rounded-pill @error('code') is-invalid @enderror"
                                        id="coupon_code"
                                        name="code"
                                        type="text"
                                        value="{{ old('code') }}"
                                        placeholder="{{ __('storefront.checkout.coupon_placeholder') }}"
                                        autocomplete="off"
                                    >
                                    <button type="submit" class="btn btn-outline-dark rounded-pill px-4">
                                        {{ __('storefront.checkout.coupon_apply') }}
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="form-check py-3 mb-0 border-bottom">
                            <input class="form-check-input" type="radio" name="payment_method_display" id="cashOnDelivery" checked disabled>
                            <label class="form-check-label fw-medium fs-13" for="cashOnDelivery">
                                {{ __('storefront.checkout.cash_on_delivery') }}
                            </label>
                        </div>
                        <p class="p-3 fs-13 checkout-bg mb-0">{{ __('storefront.checkout.cash_on_delivery_help') }}</p>

                        <p class="py-2">{{ __('storefront.checkout.privacy') }}</p>
                        @auth
                            <div class="form-check mb-2">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    value="1"
                                    id="save_address"
                                    name="save_address"
                                    form="checkout-form"
                                    @checked(old('save_address'))
                                >
                                <label class="form-check-label" for="save_address">
                                    {{ __('storefront.checkout.save_address') }}
                                </label>
                            </div>
                        @endauth
                        <div class="form-check">
                            <input
                                class="form-check-input @error('terms') is-invalid @enderror"
                                type="checkbox"
                                value="1"
                                id="terms"
                                name="terms"
                                form="checkout-form"
                                @checked(old('terms'))
                                required
                            >
                            <label class="form-check-label" for="terms">
                                {{ __('storefront.checkout.terms') }} *
                            </label>
                        </div>
                        <button type="submit" form="checkout-form" class="btn btn-teal my-3 px-5 py-3 fw-bold w-100 rounded-pill mb-3 text-uppercase">
                            {{ __('storefront.checkout.place_order') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const fields = [
                'first_name',
                'last_name',
                'phone',
                'country',
                'address_line1',
                'address_line2',
                'city',
                'state',
                'postal_code',
            ];

            document.querySelectorAll('.saved-address-option').forEach(function (input) {
                input.addEventListener('change', function () {
                    if (! input.checked) {
                        return;
                    }

                    // A new address starts empty. Saved radios refill from data-address.
                    // Do not clear on page load: a failed submit redisplays old() values.
                    const address = input.value === 'new'
                        ? {}
                        : JSON.parse(input.getAttribute('data-address') || '{}');

                    fields.forEach(function (field) {
                        const element = document.getElementById(field);
                        if (element) {
                            element.value = address[field] || '';
                        }
                    });
                });
            });
        })();
    </script>
@endpush
