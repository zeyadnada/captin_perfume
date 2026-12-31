@extends('layouts.auth')

@section('content')
    <a href="{{ route('admin.login') }}" class="auth-brand" aria-label="{{ __('admin.auth.home_aria', ['app' => config('app.name')]) }}">
        <span class="logo-mark" aria-hidden="true">{{ strtoupper(mb_substr(config('app.name'), 0, 1)) }}</span>
        <span class="logo-text">{{ config('app.name') }}</span>
    </a>

    <h1 class="auth-title">{{ __('admin.auth.forgot_title') }}</h1>
    <p class="auth-subtitle">{{ __('admin.auth.forgot_subtitle') }}</p>

    @if (session('status'))
        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    <form class="login-form" method="post" action="{{ route('admin.password.email') }}">
        @csrf

        <div class="form-group">
            <label for="email">{{ __('admin.auth.email') }}</label>
            <input
                id="email"
                class="au-input @error('email') is-invalid @enderror"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="{{ __('admin.auth.email_placeholder') }}"
                autocomplete="email"
                required
                autofocus
            >
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <button class="au-btn au-btn--green" type="submit">{{ __('admin.auth.submit_forgot') }}</button>
    </form>

    <p class="mt-3 mb-0">
        <a href="{{ route('admin.login') }}">{{ __('admin.auth.back_to_login') }}</a>
    </p>
@endsection
