@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.show') }}">{{ __('storefront.account.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.addresses.breadcrumb') }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h3 class="mb-1">{{ __('storefront.addresses.title') }}</h3>
                    <p class="text-muted mb-0">{{ __('storefront.addresses.subtitle') }}</p>
                </div>
                <a href="{{ route('account.addresses.create') }}" class="btn btn-teal rounded-pill text-uppercase">
                    {{ __('storefront.addresses.add') }}
                </a>
            </div>

            @if ($addresses->isEmpty())
                <div class="border rounded-3 p-4 p-md-5 bg-white text-center">
                    <p class="mb-3">{{ __('storefront.addresses.empty') }}</p>
                    <a href="{{ route('account.addresses.create') }}" class="btn btn-teal rounded-pill text-uppercase">
                        {{ __('storefront.addresses.add') }}
                    </a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($addresses as $address)
                        <div class="col-md-6">
                            <div class="border rounded-3 p-4 bg-white h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <h5 class="mb-0">
                                        {{ $address->label ?: $address->recipientName() }}
                                    </h5>
                                    @if ($address->is_default)
                                        <span class="badge bg-teal">{{ __('storefront.addresses.default_badge') }}</span>
                                    @endif
                                </div>
                                <p class="mb-1">{{ $address->recipientName() }}</p>
                                <p class="mb-1">{{ $address->address_line1 }}</p>
                                @if ($address->address_line2)
                                    <p class="mb-1">{{ $address->address_line2 }}</p>
                                @endif
                                <p class="mb-1">{{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}</p>
                                <p class="mb-1">{{ $address->country }}</p>
                                <p class="mb-3">{{ $address->phone }}</p>

                                <div class="storefront-account-actions d-flex flex-wrap align-items-center gap-2">
                                    <a href="{{ route('account.addresses.edit', $address) }}" class="btn btn-dark btn-sm rounded-pill text-uppercase">
                                        {{ __('storefront.addresses.edit') }}
                                    </a>
                                    @unless ($address->is_default)
                                        <form method="post" action="{{ route('account.addresses.default', $address) }}" class="mb-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill text-uppercase">
                                                {{ __('storefront.addresses.make_default') }}
                                            </button>
                                        </form>
                                    @endunless
                                    <form method="post" action="{{ route('account.addresses.destroy', $address) }}" class="mb-0" onsubmit="return confirm(@json(__('storefront.addresses.delete_confirm')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm rounded-pill text-uppercase">
                                            {{ __('storefront.addresses.delete') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-4">
                <a href="{{ route('account.show') }}" class="text-teal">{{ __('storefront.addresses.back_to_account') }}</a>
            </div>
        </div>
    </section>
@endsection
