@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.show') }}">{{ __('storefront.account.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.addresses.index') }}">{{ __('storefront.addresses.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.addresses.edit_title') }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 col-md-9">
                    <div class="border rounded-3 p-4 p-md-5 bg-white">
                        <h3 class="mb-2">{{ __('storefront.addresses.edit_title') }}</h3>
                        <p class="text-muted mb-4">{{ __('storefront.addresses.edit_subtitle') }}</p>

                        <form method="post" action="{{ route('account.addresses.update', $address) }}" class="form-comman">
                            @csrf
                            @method('PUT')
                            @include('storefront.account.addresses._form', ['address' => $address])
                            <button type="submit" class="btn btn-teal w-100 rounded-pill text-uppercase">
                                {{ __('storefront.addresses.save') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
