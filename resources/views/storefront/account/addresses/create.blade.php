@extends('layouts.storefront-account')

@section('account-breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('account.addresses.index') }}">{{ __('storefront.addresses.breadcrumb') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.addresses.create_title') }}</li>
@endsection

@section('account-content')
    <div class="border rounded-3 p-4 p-md-5 bg-white">
        <h3 class="mb-2">{{ __('storefront.addresses.create_title') }}</h3>
        <p class="text-muted mb-4">{{ __('storefront.addresses.create_subtitle') }}</p>

        <form method="post" action="{{ route('account.addresses.store') }}" class="form-comman">
            @csrf
            @include('storefront.account.addresses._form')
            <button type="submit" class="btn btn-teal rounded-pill text-uppercase px-4">
                {{ __('storefront.addresses.save') }}
            </button>
        </form>
    </div>
@endsection
