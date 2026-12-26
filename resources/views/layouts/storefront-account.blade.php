@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    @hasSection('account-breadcrumb')
                        <li class="breadcrumb-item"><a href="{{ route('account.show') }}">{{ __('storefront.account.breadcrumb') }}</a></li>
                        @yield('account-breadcrumb')
                    @else
                        <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.account.breadcrumb') }}</li>
                    @endif
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-3">
                    @include('storefront.account.partials.nav')
                </div>
                <div class="col-lg-9">
                    @yield('account-content')
                </div>
            </div>
        </div>
    </section>
@endsection
