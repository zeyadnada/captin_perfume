@extends('layouts.storefront-account')

@unless (request()->routeIs('account.show'))
    @section('account-breadcrumb')
        <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.account.profile') }}</li>
    @endsection
@endunless

@section('account-content')
    <div class="border rounded-3 p-4 p-md-5 bg-white">
        <h3 class="mb-2">{{ __('storefront.account.profile_title') }}</h3>
        <p class="text-muted mb-4">{{ __('storefront.account.profile_subtitle') }}</p>

        <form method="post" action="{{ route('account.update') }}" class="form-comman">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="fw-medium mb-2" for="name">{{ __('storefront.auth.name') }}</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    autocomplete="name"
                    required
                    class="form-control rounded-pill @error('name') is-invalid @enderror"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="fw-medium mb-2" for="email">{{ __('storefront.auth.email') }}</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $user->email) }}"
                    autocomplete="email"
                    required
                    class="form-control rounded-pill @error('email') is-invalid @enderror"
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="fw-medium mb-2" for="phone">
                    {{ __('storefront.auth.phone') }}
                    <span class="text-muted">({{ __('storefront.auth.optional') }})</span>
                </label>
                <input
                    id="phone"
                    type="text"
                    name="phone"
                    value="{{ old('phone', $user->phone) }}"
                    autocomplete="tel"
                    class="form-control rounded-pill @error('phone') is-invalid @enderror"
                >
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Required only when email or password changes, so a stolen session cannot take over the account. --}}
            <div class="mb-3">
                <label class="fw-medium mb-2" for="current_password">{{ __('storefront.account.current_password') }}</label>
                <input
                    id="current_password"
                    type="password"
                    name="current_password"
                    autocomplete="current-password"
                    class="form-control rounded-pill @error('current_password') is-invalid @enderror"
                >
                <div class="form-text">{{ __('storefront.account.current_password_hint') }}</div>
                @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="fw-medium mb-2" for="password">{{ __('storefront.account.password_optional') }}</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    class="form-control rounded-pill @error('password') is-invalid @enderror"
                >
                <div class="form-text">{{ __('storefront.account.password_hint') }}</div>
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
                    class="form-control rounded-pill"
                >
            </div>

            <button type="submit" class="btn btn-teal rounded-pill text-uppercase px-4">
                {{ __('storefront.account.save') }}
            </button>
        </form>
    </div>
@endsection
