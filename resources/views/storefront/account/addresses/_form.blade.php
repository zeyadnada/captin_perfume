@php
    $address = $address ?? null;
@endphp

<div class="mb-3">
    <label class="fw-medium mb-2" for="label">
        {{ __('storefront.addresses.label') }}
        <span class="text-muted">({{ __('storefront.auth.optional') }})</span>
    </label>
    <input
        id="label"
        type="text"
        name="label"
        value="{{ old('label', $address?->label) }}"
        class="form-control rounded-pill @error('label') is-invalid @enderror"
        placeholder="{{ __('storefront.addresses.label_placeholder') }}"
    >
    @error('label')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="fw-medium mb-2" for="first_name">{{ __('storefront.checkout.first_name') }}</label>
        <input
            id="first_name"
            type="text"
            name="first_name"
            value="{{ old('first_name', $address?->first_name) }}"
            autocomplete="given-name"
            required
            class="form-control rounded-pill @error('first_name') is-invalid @enderror"
        >
        @error('first_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="fw-medium mb-2" for="last_name">{{ __('storefront.checkout.last_name') }}</label>
        <input
            id="last_name"
            type="text"
            name="last_name"
            value="{{ old('last_name', $address?->last_name) }}"
            autocomplete="family-name"
            required
            class="form-control rounded-pill @error('last_name') is-invalid @enderror"
        >
        @error('last_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3 mt-3">
    <label class="fw-medium mb-2" for="phone">{{ __('storefront.checkout.phone') }}</label>
    <input
        id="phone"
        type="text"
        name="phone"
        value="{{ old('phone', $address?->phone) }}"
        autocomplete="tel"
        required
        class="form-control rounded-pill @error('phone') is-invalid @enderror"
    >
    @error('phone')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="fw-medium mb-2" for="country">{{ __('storefront.checkout.country') }}</label>
    <input
        id="country"
        type="text"
        name="country"
        value="{{ old('country', $address?->country) }}"
        autocomplete="country-name"
        required
        class="form-control rounded-pill @error('country') is-invalid @enderror"
    >
    @error('country')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="fw-medium mb-2" for="address_line1">{{ __('storefront.checkout.address_line1') }}</label>
    <input
        id="address_line1"
        type="text"
        name="address_line1"
        value="{{ old('address_line1', $address?->address_line1) }}"
        placeholder="{{ __('storefront.checkout.address_line1_placeholder') }}"
        autocomplete="address-line1"
        required
        class="form-control rounded-pill @error('address_line1') is-invalid @enderror"
    >
    @error('address_line1')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="fw-medium mb-2" for="address_line2">
        {{ __('storefront.checkout.address_line2') }}
        <span class="text-muted">({{ __('storefront.auth.optional') }})</span>
    </label>
    <input
        id="address_line2"
        type="text"
        name="address_line2"
        value="{{ old('address_line2', $address?->address_line2) }}"
        autocomplete="address-line2"
        class="form-control rounded-pill @error('address_line2') is-invalid @enderror"
    >
    @error('address_line2')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="fw-medium mb-2" for="city">{{ __('storefront.checkout.city') }}</label>
        <input
            id="city"
            type="text"
            name="city"
            value="{{ old('city', $address?->city) }}"
            autocomplete="address-level2"
            required
            class="form-control rounded-pill @error('city') is-invalid @enderror"
        >
        @error('city')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="fw-medium mb-2" for="state">{{ __('storefront.checkout.state') }}</label>
        <input
            id="state"
            type="text"
            name="state"
            value="{{ old('state', $address?->state) }}"
            autocomplete="address-level1"
            required
            class="form-control rounded-pill @error('state') is-invalid @enderror"
        >
        @error('state')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3 mt-3">
    <label class="fw-medium mb-2" for="postal_code">{{ __('storefront.checkout.postal_code') }}</label>
    <input
        id="postal_code"
        type="text"
        name="postal_code"
        value="{{ old('postal_code', $address?->postal_code) }}"
        autocomplete="postal-code"
        required
        class="form-control rounded-pill @error('postal_code') is-invalid @enderror"
    >
    @error('postal_code')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-check mb-4">
    <input
        class="form-check-input"
        type="checkbox"
        value="1"
        id="is_default"
        name="is_default"
        @checked(old('is_default', $address?->is_default))
    >
    <label class="form-check-label" for="is_default">
        {{ __('storefront.addresses.set_default') }}
    </label>
</div>
