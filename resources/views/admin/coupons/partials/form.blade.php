<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="mb-3">
        <label class="form-label" for="code">{{ __('admin.coupons.code') }} <span class="text-danger" aria-hidden="true">*</span></label>
        <input class="au-input @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $coupon->code) }}" required>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="type">{{ __('admin.coupons.type') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <select class="au-input @error('type') is-invalid @enderror" id="type" name="type" required>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type', $coupon->type?->value) === $type->value)>
                        {{ __('admin.coupons.types.'.$type->value) }}
                    </option>
                @endforeach
            </select>
            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="value">{{ __('admin.coupons.value') }} <span class="text-danger" aria-hidden="true">*</span></label>
            <input class="au-input @error('value') is-invalid @enderror" id="value" name="value" type="number" step="0.01" min="0.01" value="{{ old('value', $coupon->value) }}" required>
            <div class="form-text">{{ __('admin.coupons.value_hint') }}</div>
            @error('value') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="min_order_amount">{{ __('admin.coupons.min_order_amount') }}</label>
        <input class="au-input @error('min_order_amount') is-invalid @enderror" id="min_order_amount" name="min_order_amount" type="number" step="0.01" min="0" value="{{ old('min_order_amount', $coupon->min_order_amount) }}">
        @error('min_order_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="usage_limit">{{ __('admin.coupons.usage_limit') }}</label>
            <input class="au-input @error('usage_limit') is-invalid @enderror" id="usage_limit" name="usage_limit" type="number" min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}">
            @error('usage_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="usage_limit_per_customer">{{ __('admin.coupons.usage_limit_per_customer') }}</label>
            <input class="au-input @error('usage_limit_per_customer') is-invalid @enderror" id="usage_limit_per_customer" name="usage_limit_per_customer" type="number" min="1" value="{{ old('usage_limit_per_customer', $coupon->usage_limit_per_customer) }}">
            @error('usage_limit_per_customer') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="starts_at">{{ __('admin.coupons.starts_at') }}</label>
            <input class="au-input @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\\TH:i')) }}">
            @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="expires_at">{{ __('admin.coupons.expires_at') }}</label>
            <input class="au-input @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\\TH:i')) }}">
            @error('expires_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-check mb-4">
        <input type="hidden" name="is_active" value="0">
        <input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $coupon->is_active))>
        <label class="form-check-label" for="is_active">{{ __('admin.common.active') }}</label>
    </div>

    <div class="d-flex align-items-center gap-2 pt-3 border-top">
        <button class="btn btn-primary" type="submit">{{ $submitLabel }}</button>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-danger">{{ __('admin.common.cancel') }}</a>
    </div>
</form>
