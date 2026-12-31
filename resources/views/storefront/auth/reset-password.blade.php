@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('login') }}">{{ __('storefront.auth.login_title') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.auth.reset_title') }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="border rounded-3 p-4 p-md-5 bg-white">
                        <h3 class="mb-2">{{ __('storefront.auth.reset_title') }}</h3>
                        <p class="text-muted mb-4">{{ __('storefront.auth.reset_subtitle') }}</p>

                        <form method="post" action="{{ route('password.update') }}" class="form-comman">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">

                            <div class="mb-3">
                                <label class="fw-medium mb-2" for="email">{{ __('storefront.auth.email') }}</label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email', $email) }}"
                                    autocomplete="email"
                                    required
                                    class="form-control rounded-pill @error('email') is-invalid @enderror"
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="fw-medium mb-2" for="password">{{ __('storefront.auth.password') }}</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autocomplete="new-password"
                                    required
                                    class="form-control rounded-pill @error('password') is-invalid @enderror"
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label class="fw-medium mb-2" for="password_confirmation">{{ __('storefront.auth.password_confirmation') }}</label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    required
                                    class="form-control rounded-pill"
                                >
                            </div>

                            <button type="submit" class="btn btn-teal w-100 rounded-pill text-uppercase">
                                {{ __('storefront.auth.submit_reset') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
