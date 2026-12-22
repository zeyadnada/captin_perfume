@extends('layouts.admin', ['title' => __('admin.coupons.title')])

@section('content')
    <x-page-header :title="__('admin.coupons.title')" :subtitle="__('admin.coupons.index_subtitle')">
        <x-slot:actions>
            @can('create', App\Models\Coupon::class)
                <a href="{{ route('admin.coupons.create') }}" class="au-btn au-btn--green au-btn--small">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('admin.coupons.add') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            <form method="GET" action="{{ route('admin.coupons.index') }}" class="row g-3 align-items-end mb-4 p-3 rounded bg-light">
                <div class="col-md-4">
                    <label class="form-label" for="search">{{ __('admin.common.search') }}</label>
                    <input class="au-input" id="search" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.coupons.search_placeholder') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="type">{{ __('admin.coupons.type') }}</label>
                    <select class="au-input" id="type" name="type">
                        <option value="">{{ __('admin.coupons.all_types') }}</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>
                                {{ __('admin.coupons.types.'.$type->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">{{ __('admin.common.status') }}</label>
                    <select class="au-input" id="status" name="status">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        <option value="1" @selected(request('status') === '1')>{{ __('admin.common.active') }}</option>
                        <option value="0" @selected(request('status') === '0')>{{ __('admin.common.inactive') }}</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" type="submit">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        {{ __('admin.common.filter') }}
                    </button>
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" aria-label="{{ __('admin.common.reset_filters') }}">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-data2">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('admin.coupons.code') }}</th>
                            <th>{{ __('admin.coupons.type') }}</th>
                            <th>{{ __('admin.coupons.value') }}</th>
                            <th>{{ __('admin.coupons.times_used') }}</th>
                            <th>{{ __('admin.common.status') }}</th>
                            <th class="text-end">{{ __('admin.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($coupons as $coupon)
                            @php
                                $isPercentage = $coupon->type === App\Enums\CouponType::Percentage;
                                $formattedValue = $isPercentage
                                    ? rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.').'%'
                                    : number_format((float) $coupon->value, 2);
                                $unlimited = __('admin.coupons.unlimited');
                                // Everything the modal needs is already on the model, so we hand it to the
                                // browser as a data attribute instead of making an extra request.
                                $details = [
                                    'code' => $coupon->code,
                                    'type' => __('admin.coupons.types.'.$coupon->type->value),
                                    'value' => $formattedValue,
                                    'min_order_amount' => $coupon->min_order_amount !== null ? number_format((float) $coupon->min_order_amount, 2) : __('admin.common.not_set'),
                                    'usage_limit' => $coupon->usage_limit ?? $unlimited,
                                    'usage_limit_per_customer' => $coupon->usage_limit_per_customer ?? $unlimited,
                                    'times_used' => $coupon->times_used,
                                    'starts_at' => $coupon->starts_at?->format('M d, Y H:i') ?? __('admin.common.not_set'),
                                    'expires_at' => $coupon->expires_at?->format('M d, Y H:i') ?? __('admin.common.not_set'),
                                    'is_active' => $coupon->is_active,
                                    'status' => $coupon->is_active ? __('admin.common.active') : __('admin.common.inactive'),
                                    'created_at' => $coupon->created_at?->format('M d, Y H:i'),
                                    'updated_at' => $coupon->updated_at?->format('M d, Y H:i'),
                                ];
                            @endphp
                            <tr>
                                <td>{{ $loop->index + 1 }}</td>
                                <td><code>{{ $coupon->code }}</code></td>
                                <td>{{ __('admin.coupons.types.'.$coupon->type->value) }}</td>
                                <td>
                                    @if ($coupon->type === App\Enums\CouponType::Percentage)
                                        {{ rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') }}%
                                    @else
                                        {{ number_format((float) $coupon->value, 2) }}
                                    @endif
                                </td>
                                <td>
                                    {{ $coupon->times_used }}
                                    @if ($coupon->usage_limit)
                                        / {{ $coupon->usage_limit }}
                                    @endif
                                </td>
                                <td>
                                    <span class="{{ $coupon->is_active ? 'status--process' : 'status--denied' }}">
                                        {{ $coupon->is_active ? __('admin.common.active') : __('admin.common.inactive') }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="table-data-feature">
                                        @can('view', $coupon)
                                            <button type="button" class="btn btn-secondary btn-sm view-coupon-trigger d-inline-flex align-items-center justify-content-center p-0" style="width: 34px; height: 34px;" data-coupon="{{ json_encode($details) }}" aria-label="{{ __('admin.common.view_named', ['name' => $coupon->code]) }}">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                        @can('update', $coupon)
                                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-warning btn-sm d-inline-flex align-items-center justify-content-center p-0" style="width: 34px; height: 34px;" aria-label="{{ __('admin.common.edit_named', ['name' => $coupon->code]) }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </a>
                                        @endcan
                                        @can('delete', $coupon)
                                            <button class="btn btn-danger btn-sm delete-coupon-trigger d-inline-flex align-items-center justify-content-center p-0" style="width: 34px; height: 34px;" type="button" data-confirm-text="{{ __('admin.common.confirm_delete_named', ['name' => $coupon->code]) }}" data-delete-url="{{ route('admin.coupons.destroy', $coupon) }}" aria-label="{{ __('admin.common.delete_named', ['name' => $coupon->code]) }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">{{ __('admin.coupons.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $coupons->links() }}
            </div>
        </div>
    </div>

    <form id="delete-coupon-form" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>

    {{-- One shared modal; the eye buttons fill it from their data-coupon attribute.
         Pushed to the layout's top-level "modals" stack so it escapes .section__content's stacking context. --}}
    @push('modals')
    <div class="modal fade" id="coupon-details-modal" tabindex="-1" aria-labelledby="coupon-details-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="coupon-details-title">{{ __('admin.coupons.details_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('admin.common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">{{ __('admin.coupons.code') }}</dt>
                        <dd class="col-sm-7"><code data-field="code"></code></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.type') }}</dt>
                        <dd class="col-sm-7" data-field="type"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.value') }}</dt>
                        <dd class="col-sm-7" data-field="value"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.min_order_amount') }}</dt>
                        <dd class="col-sm-7" data-field="min_order_amount"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.usage_limit') }}</dt>
                        <dd class="col-sm-7" data-field="usage_limit"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.usage_limit_per_customer') }}</dt>
                        <dd class="col-sm-7" data-field="usage_limit_per_customer"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.times_used') }}</dt>
                        <dd class="col-sm-7" data-field="times_used"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.starts_at') }}</dt>
                        <dd class="col-sm-7" data-field="starts_at"></dd>
                        <dt class="col-sm-5">{{ __('admin.coupons.expires_at') }}</dt>
                        <dd class="col-sm-7" data-field="expires_at"></dd>
                        <dt class="col-sm-5">{{ __('admin.common.status') }}</dt>
                        <dd class="col-sm-7"><span data-field="status"></span></dd>
                        <dt class="col-sm-5">{{ __('admin.common.created') }}</dt>
                        <dd class="col-sm-7" data-field="created_at"></dd>
                        <dt class="col-sm-5">{{ __('admin.common.last_updated') }}</dt>
                        <dd class="col-sm-7" data-field="updated_at"></dd>
                    </dl>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('admin.common.close') }}</button>
                </div>
            </div>
        </div>
    </div>
    @endpush

    @push('scripts')
        <script>
            const couponModalElement = document.getElementById('coupon-details-modal');
            const couponModal = new bootstrap.Modal(couponModalElement);

            document.querySelectorAll('.view-coupon-trigger').forEach(button => {
                button.addEventListener('click', () => {
                    const coupon = JSON.parse(button.dataset.coupon);

                    // textContent (not innerHTML) keeps the values from being interpreted as HTML.
                    couponModalElement.querySelectorAll('[data-field]').forEach(element => {
                        element.textContent = coupon[element.dataset.field] ?? '';
                    });

                    const status = couponModalElement.querySelector('[data-field="status"]');
                    status.className = coupon.is_active ? 'status--process' : 'status--denied';

                    couponModal.show();
                });
            });

            document.querySelectorAll('.delete-coupon-trigger').forEach(button => {
                button.addEventListener('click', async () => {
                    const { isConfirmed } = await Swal.fire({
                        title: @json(__('admin.coupons.confirm_delete_title')),
                        text: button.dataset.confirmText,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: @json(__('admin.common.confirm_delete_button')),
                        confirmButtonColor: '#dc3545'
                    });

                    if (isConfirmed) {
                        document.getElementById('delete-coupon-form').action = button.dataset.deleteUrl;
                        document.getElementById('delete-coupon-form').submit();
                    }
                });
            });
        </script>
    @endpush
@endsection
