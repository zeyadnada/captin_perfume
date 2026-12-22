@extends('layouts.storefront')

@section('content')
    <section class="main-project-section">
        <div class="container">
            <nav aria-label="breadcrumb" class="py-3">
                <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('storefront.nav.home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('account.show') }}">{{ __('storefront.account.breadcrumb') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.reviews.breadcrumb') }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="storefront-account">
        <div class="container">
            <div class="mb-4">
                <h3 class="mb-1">{{ __('storefront.reviews.title') }}</h3>
                <p class="text-muted mb-0">{{ __('storefront.reviews.subtitle') }}</p>
            </div>

            @if ($reviews->isEmpty())
                <div class="border rounded-3 p-4 p-md-5 bg-white text-center">
                    <p class="mb-3">{{ __('storefront.reviews.empty') }}</p>
                    <a href="{{ route('shop.index') }}" class="btn btn-teal rounded-pill text-uppercase">
                        {{ __('storefront.orders.shop_now') }}
                    </a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($reviews as $review)
                        <div class="col-lg-6">
                            <div class="border rounded-3 p-4 bg-white h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h5 class="mb-1">
                                            @if ($review->product)
                                                <a href="{{ route('shop.show', $review->product->slug) }}" class="text-body">{{ $review->product->name }}</a>
                                            @else
                                                {{ __('storefront.reviews.product_unavailable') }}
                                            @endif
                                        </h5>
                                    </div>
                                    <form method="post" action="{{ route('account.reviews.destroy', $review) }}" onsubmit="return confirm(@json(__('storefront.reviews.delete_confirm')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">
                                            {{ __('storefront.reviews.delete') }}
                                        </button>
                                    </form>
                                </div>

                                @include('storefront.partials.rating-stars', ['rating' => $review->rating])

                                @include('storefront.partials.review-form', [
                                    'formId' => 'account-review-'.$review->id,
                                    'action' => route('account.reviews.update', $review),
                                    'method' => 'PUT',
                                    'review' => $review,
                                    'submitLabel' => __('storefront.reviews.update'),
                                ])
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">{{ $reviews->links() }}</div>
            @endif

            <div class="mt-4">
                <a href="{{ route('account.show') }}" class="text-teal">{{ __('storefront.reviews.back_to_account') }}</a>
            </div>
        </div>
    </section>
@endsection
