@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('login') }}">{{ __('storefront.auth.login_title') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.auth.forgot_title') }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="border rounded-3 p-4 p-md-5 bg-white">
                        <h3 class="mb-2">{{ __('storefront.auth.forgot_title') }}</h3>
                        <p class="text-muted mb-4">{{ __('storefront.auth.forgot_subtitle') }}</p>

                        @if (session('status'))
                            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
                        @endif

                        <form method="post" action="{{ route('password.email') }}" class="form-comman">
                            @csrf

                            <div class="mb-4">
                                <label class="fw-medium mb-2" for="email">{{ __('storefront.auth.email') }}</label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    required
                                    autofocus
                                    class="form-control rounded-pill @error('email') is-invalid @enderror"
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-teal w-100 rounded-pill text-uppercase">
                                {{ __('storefront.auth.submit_forgot') }}
                            </button>
                        </form>

                        <p class="mt-4 mb-0 text-center">
                            <a href="{{ route('login') }}">{{ __('storefront.auth.login_link') }}</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
