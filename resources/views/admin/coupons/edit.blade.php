@extends('layouts.admin', ['title' => __('admin.coupons.edit_title')])

@section('content')
    <x-page-header :title="__('admin.coupons.edit_title')" :subtitle="__('admin.coupons.edit_subtitle')" />

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            @include('admin.coupons.partials.form', [
                'coupon' => $coupon,
                'types' => $types,
                'action' => route('admin.coupons.update', $coupon),
                'method' => 'PUT',
                'submitLabel' => __('admin.coupons.submit_update'),
            ])
        </div>
    </div>
@endsection