@extends('layouts.admin', ['title' => $order->order_number])

@section('content')
    <x-page-header :title="$order->order_number" :subtitle="__('admin.orders.show_subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.orders.index') }}" class="au-btn btn btn-secondary au-btn--small">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('admin.orders.back_to_orders') }}
            </a>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="au-card m-b-30">
                <div class="au-card-inner">
                    <h3 class="title-2 m-b-30">{{ __('admin.orders.details') }}</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('admin.orders.order_number') }}</dt>
                        <dd class="col-sm-8"><code>{{ $order->order_number }}</code></dd>

                        <dt class="col-sm-4">{{ __('admin.common.status') }}</dt>
                        <dd class="col-sm-8">
                            {{-- status is an enum. ->value is the stored string used as the translation key. --}}
                            <span class="{{ $order->status === \App\Enums\OrderStatus::Cancelled ? 'status--denied' : 'status--process' }}">
                                {{ __('admin.orders.statuses.'.$order->status->value) }}
                            </span>
                        </dd>

                        <dt class="col-sm-4">{{ __('admin.orders.payment_method') }}</dt>
                        <dd class="col-sm-8">{{ __('admin.orders.payment_methods.'.$order->payment_method->value) }}</dd>

                        <dt class="col-sm-4">{{ __('admin.orders.payment_status') }}</dt>
                        <dd class="col-sm-8">{{ __('admin.orders.payment_statuses.'.$order->payment_status->value) }}</dd>

                        <dt class="col-sm-4">{{ __('admin.orders.placed_at') }}</dt>
                        {{-- ?-> is a nullsafe call. It returns null instead of erroring if placed_at is empty. --}}
                        <dd class="col-sm-8">{{ $order->placed_at?->format('M j, Y g:i A') }}</dd>

                        <dt class="col-sm-4">{{ __('admin.orders.customer') }}</dt>
                        <dd class="col-sm-8">
                            {{ $order->customerName() }}
                            @if (! $order->user_id)
                                <span class="badge bg-secondary">{{ __('admin.orders.guest') }}</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4">{{ __('admin.auth.email') }}</dt>
                        <dd class="col-sm-8">{{ $order->email }}</dd>

                        <dt class="col-sm-4">{{ __('admin.orders.phone') }}</dt>
                        <dd class="col-sm-8">{{ $order->phone }}</dd>
                    </dl>
                </div>
            </div>

            <div class="au-card m-b-30">
                <div class="au-card-inner">
                    <h3 class="title-2 m-b-30">{{ __('admin.orders.delivery') }}</h3>
                    <p class="mb-1">{{ $order->address_line1 }}</p>
                    @if ($order->address_line2)
                        <p class="mb-1">{{ $order->address_line2 }}</p>
                    @endif
                    <p class="mb-1">{{ $order->city }}, {{ $order->state }} {{ $order->postal_code }}</p>
                    <p class="mb-0">{{ $order->country }}</p>
                    @if ($order->notes)
                        <hr>
                        <h4 class="fs-6">{{ __('admin.orders.notes') }}</h4>
                        <p class="mb-0 text-break">{{ $order->notes }}</p>
                    @endif
                </div>
            </div>

            <div class="au-card m-b-30">
                <div class="au-card-inner">
                    <h3 class="title-2 m-b-30">{{ __('admin.orders.items') }}</h3>
                    <div class="table-responsive">
                        <table class="table table-data2">
                            <thead>
                                <tr>
                                    <th>{{ __('admin.common.product') }}</th>
                                    <th>{{ __('admin.common.sku') }}</th>
                                    <th>{{ __('admin.common.variant') }}</th>
                                    <th>{{ __('admin.common.price') }}</th>
                                    <th>{{ __('admin.common.quantity') }}</th>
                                    <th>{{ __('admin.orders.line_total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td><strong>{{ $item->product_name }}</strong></td>
                                        <td>{{ $item->variant_sku ?: __('admin.common.not_assigned') }}</td>
                                        <td>{{ $item->variant_label }}</td>
                                        <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ number_format((float) $item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <dl class="row mb-0 mt-3">
                        <dt class="col-sm-8 text-sm-end">{{ __('admin.orders.subtotal') }}</dt>
                        <dd class="col-sm-4 text-sm-end">{{ number_format((float) $order->subtotal, 2) }}</dd>
                        <dt class="col-sm-8 text-sm-end">{{ __('admin.orders.discount') }}</dt>
                        <dd class="col-sm-4 text-sm-end">
                            {{ number_format((float) $order->discount_amount, 2) }}
                            @if ($order->coupon_code)
                                <span class="d-block text-muted">{{ $order->coupon_code }}</span>
                            @endif
                        </dd>
                        <dt class="col-sm-8 text-sm-end">{{ __('admin.orders.shipping') }}</dt>
                        <dd class="col-sm-4 text-sm-end">{{ number_format((float) $order->shipping_amount, 2) }}</dd>
                        <dt class="col-sm-8 text-sm-end">{{ __('admin.orders.tax') }}</dt>
                        <dd class="col-sm-4 text-sm-end">{{ number_format((float) $order->tax_amount, 2) }}</dd>
                        <dt class="col-sm-8 text-sm-end">{{ __('admin.orders.total') }}</dt>
                        <dd class="col-sm-4 text-sm-end"><strong>{{ number_format((float) $order->total, 2) }}</strong></dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="au-card m-b-30">
                <div class="au-card-inner">
                    <h3 class="title-2 m-b-30">{{ __('admin.orders.update_status') }}</h3>

                    {{-- @can asks OrderPolicy::update(). View-only staff see the message below. --}}
                    @can('update', $order)
                        @if ($order->allowedTransitions() === [])
                            <p class="text-muted mb-0">{{ __('admin.orders.no_further_actions') }}</p>
                        @else
                            <div class="d-grid gap-2">
                                @foreach ($order->allowedTransitions() as $nextStatus)
                                    <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                        @csrf
                                        {{-- Browsers only send GET/POST. @method('PATCH') adds a hidden field Laravel reads. --}}
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $nextStatus->value }}">
                                        <button type="submit" class="btn {{ $nextStatus === \App\Enums\OrderStatus::Cancelled ? 'btn-outline-danger' : 'btn-primary' }} w-100">
                                            {{ __('admin.orders.actions.'.$nextStatus->value) }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <p class="text-muted mb-0">{{ __('admin.orders.view_only') }}</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
