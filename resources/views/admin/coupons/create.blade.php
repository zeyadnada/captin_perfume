@extends('layouts.admin', ['title' => __('admin.coupons.create_title')])

@section('content')
    <x-page-header :title="__('admin.coupons.create_title')" :subtitle="__('admin.coupons.create_subtitle')" />

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            @include('admin.coupons.partials.form', [
                'coupon' => new \App\Models\Coupon(['is_active' => true, 'type' => \App\Enums\CouponType::Percentage]),
                'types' => $types,
                'action' => route('admin.coupons.store'),
                'method' => 'POST',
                'submitLabel' => __('admin.coupons.submit_create'),
            ])
        </div>
    </div>
@endsection
