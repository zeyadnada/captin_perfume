@extends('layouts.admin', ['title' => __('admin.reviews.show_title')])

@section('content')
    <x-page-header :title="__('admin.reviews.show_title')" :subtitle="__('admin.reviews.show_subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.reviews.index') }}" class="au-btn btn btn-secondary au-btn--small">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('admin.reviews.back_to_reviews') }}
            </a>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="au-card m-b-30">
                <div class="au-card-inner">
                    <h3 class="title-2 m-b-30">{{ __('admin.reviews.details') }}</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('admin.common.product') }}</dt>
                        <dd class="col-sm-8">{{ $review->product?->name ?? __('admin.common.not_assigned') }}</dd>

                        <dt class="col-sm-4">{{ __('admin.reviews.author') }}</dt>
                        <dd class="col-sm-8">
                            {{ $review->author_name }}
                            @if ($review->user)
                                <div class="text-muted small">{{ $review->user->email }}</div>
                            @endif
                        </dd>

                        <dt class="col-sm-4">{{ __('admin.reviews.rating') }}</dt>
                        <dd class="col-sm-8">{{ $review->rating }} / 5</dd>

                        <dt class="col-sm-4">{{ __('admin.reviews.title_label') }}</dt>
                        <dd class="col-sm-8">{{ $review->title ?: __('admin.common.not_set') }}</dd>

                        <dt class="col-sm-4">{{ __('admin.reviews.body') }}</dt>
                        <dd class="col-sm-8 text-break">{{ $review->body }}</dd>

                        <dt class="col-sm-4">{{ __('admin.common.status') }}</dt>
                        <dd class="col-sm-8">
                            <span class="{{ $review->is_approved ? 'status--process' : 'status--denied' }}">
                                {{ $review->is_approved ? __('admin.reviews.approved') : __('admin.reviews.pending') }}
                            </span>
                        </dd>

                        <dt class="col-sm-4">{{ __('admin.common.created') }}</dt>
                        <dd class="col-sm-8">{{ $review->created_at?->format('M j, Y g:i A') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="au-card m-b-30">
                <div class="au-card-inner">
                    <h3 class="title-2 m-b-30">{{ __('admin.reviews.moderation') }}</h3>

                    @can('update', $review)
                        <div class="d-grid gap-2">
                            @unless ($review->is_approved)
                                <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-primary w-100">{{ __('admin.reviews.approve') }}</button>
                                </form>
                            @endunless

                            @if ($review->is_approved)
                                <form method="POST" action="{{ route('admin.reviews.hide', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-secondary w-100">{{ __('admin.reviews.hide') }}</button>
                                </form>
                            @endif
                        </div>
                    @else
                        <p class="text-muted mb-0">{{ __('admin.reviews.view_only') }}</p>
                    @endcan

                    @can('delete', $review)
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="mt-3" onsubmit="return confirm(@json(__('admin.reviews.confirm_delete_title')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">{{ __('admin.common.delete') }}</button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
